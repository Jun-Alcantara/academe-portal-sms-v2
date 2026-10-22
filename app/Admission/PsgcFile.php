<?php

namespace App\Admission;

use Generator;
use RuntimeException;
use XMLReader;
use ZipArchive;

/**
 * Reads the PSA's PSGC publication: the Excel file it publishes, or the same
 * sheet saved as CSV.
 *
 * An .xlsx file is a zip of XML, so it is read with what PHP already has
 * rather than a spreadsheet package. Only three columns matter, found by
 * their headings wherever they sit: the 10-digit PSGC code, the name, and
 * the geographic level (Reg, Prov, Dist, City, Mun, SubMun, Bgy).
 */
class PsgcFile
{
    /**
     * Every area in the file, as code, name and level.
     *
     * @return Generator<int, array{code: string, name: string, level: string}>
     */
    public function areas(string $path): Generator
    {
        $rows = str_ends_with(strtolower($path), '.csv') ? $this->csvRows($path) : $this->xlsxRows($path);
        $columns = null;

        foreach ($rows as $row) {
            if ($columns === null) {
                $columns = $this->columnsFrom($row);

                continue;
            }

            $code = preg_replace('/\D/', '', (string) ($row[$columns['code']] ?? ''));
            $name = trim((string) ($row[$columns['name']] ?? ''));
            $level = trim((string) ($row[$columns['level']] ?? ''));

            if (strlen($code) === 9) {
                // A code saved as a number loses its leading zero.
                $code = '0'.$code;
            }

            if (strlen($code) !== 10 || $name === '' || $level === '') {
                continue;
            }

            yield ['code' => $code, 'name' => $name, 'level' => $level];
        }

        if ($columns === null) {
            throw new RuntimeException('No PSGC heading row was found. Expected columns for the PSGC code, Name and Geographic Level.');
        }
    }

    /**
     * Where the three columns are, once the heading row is reached. Rows
     * above the headings (the PSA puts titles there) return null, so the
     * search goes on.
     *
     * @param  array<int, string>  $row
     * @return array{code: int, name: int, level: int}|null
     */
    private function columnsFrom(array $row): ?array
    {
        $find = fn (callable $matches) => collect($row)->search(fn ($cell) => $matches(strtolower(trim((string) $cell))));

        $code = $find(fn (string $cell) => str_contains($cell, 'psgc') && ! str_contains($cell, 'correspondence'));
        $name = $find(fn (string $cell) => $cell === 'name');
        $level = $find(fn (string $cell) => str_contains($cell, 'geographic level') || $cell === 'level');

        return $code === false || $name === false || $level === false
            ? null
            : ['code' => $code, 'name' => $name, 'level' => $level];
    }

    /**
     * @return Generator<int, array<int, string>>
     */
    private function csvRows(string $path): Generator
    {
        $handle = fopen($path, 'r') ?: throw new RuntimeException("Cannot open {$path}.");

        try {
            while (($row = fgetcsv($handle, escape: '')) !== false) {
                yield array_map(fn ($cell) => (string) $cell, $row);
            }
        } finally {
            fclose($handle);
        }
    }

    /**
     * The rows of the sheet named PSGC, or of the first sheet if none is.
     *
     * @return Generator<int, array<int, string>>
     */
    private function xlsxRows(string $path): Generator
    {
        $zip = new ZipArchive;

        if ($zip->open($path) !== true) {
            throw new RuntimeException("Cannot open {$path} as an Excel file.");
        }

        try {
            $strings = $this->sharedStrings($zip);
            $sheet = $zip->getFromName($this->sheetPath($zip));

            if ($sheet === false) {
                throw new RuntimeException('The workbook has no readable sheet.');
            }

            $reader = new XMLReader;
            $reader->XML($sheet);

            $row = null;
            $column = 0;
            $type = null;

            while ($reader->read()) {
                if ($reader->nodeType === XMLReader::ELEMENT && $reader->localName === 'row') {
                    $row = [];
                } elseif ($reader->nodeType === XMLReader::ELEMENT && $reader->localName === 'c') {
                    $column = $this->columnIndex((string) $reader->getAttribute('r'));
                    $type = $reader->getAttribute('t');
                } elseif ($reader->nodeType === XMLReader::ELEMENT && in_array($reader->localName, ['v', 't'], true) && $row !== null) {
                    $value = $reader->readString();
                    $row[$column] = ($row[$column] ?? '').($type === 's' ? ($strings[(int) $value] ?? '') : $value);
                } elseif ($reader->nodeType === XMLReader::END_ELEMENT && $reader->localName === 'row' && $row !== null) {
                    yield $row;
                    $row = null;
                }
            }
        } finally {
            $zip->close();
        }
    }

    /**
     * @return list<string>
     */
    private function sharedStrings(ZipArchive $zip): array
    {
        $xml = $zip->getFromName('xl/sharedStrings.xml');

        if ($xml === false) {
            return [];
        }

        $strings = [];
        $reader = new XMLReader;
        $reader->XML($xml);

        while ($reader->read()) {
            if ($reader->nodeType === XMLReader::ELEMENT && $reader->localName === 'si') {
                $strings[] = $reader->readString();
            }
        }

        return $strings;
    }

    private function sheetPath(ZipArchive $zip): string
    {
        $workbook = simplexml_load_string((string) $zip->getFromName('xl/workbook.xml'));
        $relations = simplexml_load_string((string) $zip->getFromName('xl/_rels/workbook.xml.rels'));

        if ($workbook === false || $relations === false) {
            return 'xl/worksheets/sheet1.xml';
        }

        $sheets = $workbook->children('http://schemas.openxmlformats.org/spreadsheetml/2006/main')->sheets->sheet;
        $chosen = null;

        foreach ($sheets as $sheet) {
            $chosen ??= $sheet;

            // Plain attributes, read without the namespace the element was reached through.
            if (strtolower(trim((string) $sheet->attributes()['name'])) === 'psgc') {
                $chosen = $sheet;
                break;
            }
        }

        $relationId = $chosen === null
            ? null
            : (string) $chosen->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id'];

        foreach ($relations->children('http://schemas.openxmlformats.org/package/2006/relationships')->Relationship as $relation) {
            $attributes = $relation->attributes();

            if ((string) $attributes['Id'] === $relationId) {
                return 'xl/'.ltrim(str_replace('/xl/', '', (string) $attributes['Target']), '/');
            }
        }

        return 'xl/worksheets/sheet1.xml';
    }

    /** "C12" is column 2, counting from 0. */
    private function columnIndex(string $reference): int
    {
        $letters = preg_replace('/\d/', '', $reference);
        $index = 0;

        foreach (str_split($letters) as $letter) {
            $index = $index * 26 + (ord($letter) - 64);
        }

        return max(0, $index - 1);
    }
}
