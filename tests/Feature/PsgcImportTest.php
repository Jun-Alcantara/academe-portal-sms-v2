<?php

namespace Tests\Feature;

use App\Models\PsgcArea;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use ZipArchive;

/**
 * Loading the PSA's PSGC list, which the admission form's address is picked
 * from. The file says what each area is; what it sits under comes from the
 * code, so these cover the three shapes the Philippines actually has: a
 * province with cities under it, a city straight under its region, and a
 * city with sub-municipalities between it and its barangays.
 */
class PsgcImportTest extends TestCase
{
    use RefreshDatabase;

    private const ROWS = [
        ['0700000000', 'Region VII (Central Visayas)', 'Reg'],
        ['0702200000', 'Cebu', 'Prov'],
        ['0702201000', 'City of Danao', 'City'],
        ['0702201001', 'Poblacion', 'Bgy'],
        ['0730600000', 'City of Cebu', 'City'],
        ['0730600001', 'Lahug', 'Bgy'],
        ['1300000000', 'National Capital Region (NCR)', 'Reg'],
        ['1380600000', 'City of Manila', 'City'],
        ['1380601000', 'Tondo I/II', 'SubMun'],
        ['1380601001', 'Barangay 1', 'Bgy'],
    ];

    public function test_a_csv_of_the_psgc_sheet_is_loaded_with_every_area_under_the_right_parent(): void
    {
        $path = $this->csv();

        $this->artisan('psgc:import', ['file' => $path])->assertSuccessful();

        $this->assertSame(10, PsgcArea::count());
        $this->assertAreas();
    }

    public function test_the_excel_file_the_psa_publishes_is_read_directly(): void
    {
        $path = $this->xlsx();

        $this->artisan('psgc:import', ['file' => $path])->assertSuccessful();

        $this->assertAreas();
    }

    public function test_importing_again_replaces_the_list_rather_than_adding_to_it(): void
    {
        $this->artisan('psgc:import', ['file' => $this->csv()])->assertSuccessful();
        $this->artisan('psgc:import', ['file' => $this->csv(array_slice(self::ROWS, 0, 4))])->assertSuccessful();

        $this->assertSame(4, PsgcArea::count());
        $this->assertNull(PsgcArea::find('0730600000'));
    }

    public function test_a_missing_file_or_one_without_the_headings_is_refused(): void
    {
        $this->artisan('psgc:import', ['file' => '/no/such/file.xlsx'])->assertFailed();

        $path = tempnam(sys_get_temp_dir(), 'psgc').'.csv';
        file_put_contents($path, "a,b,c\n1,2,3\n");

        $this->artisan('psgc:import', ['file' => $path])->assertFailed();
        $this->assertSame(0, PsgcArea::count());
    }

    private function assertAreas(): void
    {
        // Under its province.
        $this->assertSame('0702200000', PsgcArea::find('0702201000')->parent_code);
        $this->assertSame('0702201000', PsgcArea::find('0702201001')->city_code);

        // A highly urbanised city sits straight under its region.
        $this->assertSame('0700000000', PsgcArea::find('0730600000')->parent_code);
        $this->assertSame('0730600000', PsgcArea::find('0730600001')->city_code);

        // A Manila barangay sits under its sub-municipality, and still belongs to Manila.
        $this->assertSame('1380601000', PsgcArea::find('1380601001')->parent_code);
        $this->assertSame('1380600000', PsgcArea::find('1380601001')->city_code);
        $this->assertSame('1380600000', PsgcArea::find('1380601000')->parent_code);
    }

    /**
     * The PSA's sheet has title rows above its headings and more columns
     * than these, so both are here.
     *
     * @param  list<array{0: string, 1: string, 2: string}>  $rows
     */
    private function csv(array $rows = self::ROWS): string
    {
        $path = tempnam(sys_get_temp_dir(), 'psgc').'.csv';
        $handle = fopen($path, 'w');

        fputcsv($handle, ['Philippine Standard Geographic Code (PSGC)'], escape: '');
        fputcsv($handle, ['10-digit PSGC', 'Name', 'Correspondence Code', 'Geographic Level', 'Old names'], escape: '');

        foreach ($rows as [$code, $name, $level]) {
            fputcsv($handle, [$code, $name, '', $level, ''], escape: '');
        }

        fclose($handle);

        return $path;
    }

    /** A minimal workbook: a cover sheet first, then the PSGC sheet, using shared strings. */
    private function xlsx(): string
    {
        $strings = ['10-digit PSGC', 'Name', 'Geographic Level'];
        $cells = fn (int $row, array $values) => '<row r="'.$row.'">'.implode('', array_map(
            fn ($value, $column) => '<c r="'.chr(65 + $column).$row.'" t="inlineStr"><is><t>'.htmlspecialchars($value).'</t></is></c>',
            $values,
            array_keys($values),
        )).'</row>';

        $sheet = '<row r="1"><c r="A1" t="s"><v>0</v></c><c r="B1" t="s"><v>1</v></c><c r="C1" t="s"><v>2</v></c></row>';

        foreach (self::ROWS as $index => $row) {
            // The PSA saves codes as numbers, so the leading zero is lost.
            $sheet .= str_replace(
                '<c r="A'.($index + 2).'" t="inlineStr"><is><t>'.$row[0].'</t></is></c>',
                '<c r="A'.($index + 2).'"><v>'.ltrim($row[0], '0').'</v></c>',
                $cells($index + 2, $row),
            );
        }

        $path = tempnam(sys_get_temp_dir(), 'psgc').'.xlsx';
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('xl/workbook.xml', '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Notes" sheetId="1" r:id="rId1"/><sheet name="PSGC" sheetId="2" r:id="rId2"/></sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Target="worksheets/sheet2.xml"/></Relationships>');
        $zip->addFromString('xl/sharedStrings.xml', '<sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'.implode('', array_map(fn ($text) => "<si><t>{$text}</t></si>", $strings)).'</sst>');
        $zip->addFromString('xl/worksheets/sheet1.xml', '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData><row r="1"><c r="A1" t="inlineStr"><is><t>Read me</t></is></c></row></sheetData></worksheet>');
        $zip->addFromString('xl/worksheets/sheet2.xml', '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>'.$sheet.'</sheetData></worksheet>');
        $zip->close();

        return $path;
    }
}
