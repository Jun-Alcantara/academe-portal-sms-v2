<?php

namespace App\Admission;

use App\Models\PsgcArea;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * The address lists, from the PSA's official PSGC list: regions, then the
 * provinces of a region, then the cities and municipalities of a province,
 * then the barangays of a city.
 *
 * Not every region has provinces all the way down. A highly urbanised or
 * independent city sits straight under its region, and Metro Manila's
 * cities sit under districts. A region with cities of its own offers them
 * under INDEPENDENT, so every city can be reached the same way: region,
 * then "province", then city, then barangay.
 */
class Places
{
    /** The "province" a region's own cities are listed under. */
    public const INDEPENDENT = 'independent';

    /**
     * @return Collection<int, array{code: string, name: string}>
     */
    public function regions(): Collection
    {
        return $this->listed(PsgcArea::query()->where('level', PsgcArea::REGION));
    }

    /**
     * A region's provinces (or districts), and the independent cities
     * entry when the region has cities of its own.
     *
     * @return Collection<int, array{code: string, name: string}>
     */
    public function provinces(string $regionCode): Collection
    {
        $provinces = $this->listed(PsgcArea::query()
            ->where('parent_code', $regionCode)
            ->whereIn('level', [PsgcArea::PROVINCE, PsgcArea::DISTRICT]));

        if ($this->ownCities($regionCode)->exists()) {
            $provinces->push(['code' => self::INDEPENDENT, 'name' => 'Independent cities']);
        }

        return $provinces;
    }

    /**
     * The cities and municipalities of a province, or a region's own
     * cities when the province is INDEPENDENT.
     *
     * @return Collection<int, array{code: string, name: string}>
     */
    public function cities(string $regionCode, string $provinceCode): Collection
    {
        if ($provinceCode === self::INDEPENDENT) {
            return $this->listed($this->ownCities($regionCode));
        }

        return $this->listed(PsgcArea::query()
            ->where('parent_code', $provinceCode)
            ->whereIn('level', [PsgcArea::CITY, PsgcArea::MUNICIPALITY]));
    }

    /**
     * @return Collection<int, array{code: string, name: string}>
     */
    public function barangays(string $cityCode): Collection
    {
        return $this->listed(PsgcArea::query()
            ->where('city_code', $cityCode)
            ->where('level', PsgcArea::BARANGAY));
    }

    /**
     * The address as answered, checked from the barangay up, with each
     * place's name beside its code, or null if any step does not lead to
     * the one before it.
     *
     * @param  array{region?: mixed, province?: mixed, city?: mixed, barangay?: mixed, street?: mixed}  $answer
     * @return array{region: array{code: string, name: string}, province: array{code: string, name: string}|null, city: array{code: string, name: string}, barangay: array{code: string, name: string}, street: string}|null
     */
    public function resolve(array $answer): ?array
    {
        $codes = array_map(fn ($value) => is_string($value) ? $value : '', [
            'region' => $answer['region'] ?? '',
            'province' => $answer['province'] ?? '',
            'city' => $answer['city'] ?? '',
            'barangay' => $answer['barangay'] ?? '',
        ]);

        $barangay = PsgcArea::query()->where('level', PsgcArea::BARANGAY)->find($codes['barangay']);
        $city = PsgcArea::query()->whereIn('level', [PsgcArea::CITY, PsgcArea::MUNICIPALITY])->find($codes['city']);
        $region = PsgcArea::query()->where('level', PsgcArea::REGION)->find($codes['region']);

        if ($barangay === null || $city === null || $region === null || $barangay->city_code !== $city->code) {
            return null;
        }

        $independent = $city->parent_code === $region->code;

        if ($independent) {
            if ($codes['province'] !== self::INDEPENDENT) {
                return null;
            }

            $province = null;
        } else {
            $province = PsgcArea::query()
                ->whereIn('level', [PsgcArea::PROVINCE, PsgcArea::DISTRICT])
                ->where('parent_code', $region->code)
                ->find($codes['province']);

            if ($province === null || $city->parent_code !== $province->code) {
                return null;
            }
        }

        $named = fn (PsgcArea $area) => ['code' => $area->code, 'name' => $area->name];

        return [
            'region' => $named($region),
            'province' => $province === null ? null : $named($province),
            'city' => $named($city),
            'barangay' => $named($barangay),
            'street' => trim(is_string($answer['street'] ?? null) ? $answer['street'] : ''),
        ];
    }

    /**
     * @return Builder<PsgcArea>
     */
    private function ownCities(string $regionCode): Builder
    {
        return PsgcArea::query()
            ->where('parent_code', $regionCode)
            ->whereIn('level', [PsgcArea::CITY, PsgcArea::MUNICIPALITY]);
    }

    /**
     * @param  Builder<PsgcArea>  $query
     * @return Collection<int, array{code: string, name: string}>
     */
    private function listed(Builder $query): Collection
    {
        return $query->orderBy('name')->get(['code', 'name'])
            ->map(fn (PsgcArea $area) => ['code' => $area->code, 'name' => $area->name])
            ->values();
    }
}
