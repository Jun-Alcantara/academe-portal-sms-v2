<?php

namespace App\Admission;

use App\Models\PsgcArea;
use Illuminate\Support\Facades\DB;

/**
 * Replaces the address list with the PSA's latest PSGC publication.
 *
 * The file says what each area is and gives its code, but not what it sits
 * under. That comes from the code itself: two digits of region, three of
 * province, two of city or municipality, three of barangay. Each area's
 * parent is the nearest area above it whose code the file actually has,
 * which is what puts a highly urbanised city straight under its region,
 * and a Manila barangay under its sub-municipality.
 *
 * All or nothing: the old list stays until the new one is fully written.
 */
class ImportPsgc
{
    private const CHUNK = 1000;

    public function __construct(private readonly PsgcFile $file) {}

    /**
     * @return array<string, int> how many areas of each level were written
     */
    public function import(string $path): array
    {
        $areas = [];

        foreach ($this->file->areas($path) as $area) {
            $areas[$area['code']] = $area;
        }

        foreach ($areas as $code => $area) {
            $areas[$code]['parent_code'] = $this->parentOf($code, $areas);
        }

        foreach ($areas as $code => $area) {
            $areas[$code]['city_code'] = $area['level'] === PsgcArea::BARANGAY ? $this->cityOf($code, $areas) : null;
        }

        DB::transaction(function () use ($areas) {
            PsgcArea::query()->delete();

            foreach (array_chunk(array_values($areas), self::CHUNK) as $chunk) {
                PsgcArea::query()->insert($chunk);
            }
        });

        return collect($areas)->countBy('level')->all();
    }

    /**
     * @param  array<string, array<string, mixed>>  $areas
     */
    private function parentOf(string $code, array $areas): ?string
    {
        foreach ([7, 5, 2] as $kept) {
            $candidate = str_pad(substr($code, 0, $kept), 10, '0');

            if ($candidate !== $code && isset($areas[$candidate])) {
                return $candidate;
            }
        }

        return null;
    }

    /**
     * The city or municipality a barangay belongs to, however many steps up.
     *
     * @param  array<string, array<string, mixed>>  $areas
     */
    private function cityOf(string $code, array $areas): ?string
    {
        $parent = $areas[$code]['parent_code'];

        while ($parent !== null) {
            if (in_array($areas[$parent]['level'], [PsgcArea::CITY, PsgcArea::MUNICIPALITY], true)) {
                return $parent;
            }

            $parent = $areas[$parent]['parent_code'];
        }

        return null;
    }
}
