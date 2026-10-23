<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * One place on the PSA's official list: a region, province, district, city,
 * municipality, sub-municipality or barangay.
 *
 * Shared by every school, so it does not belong to one. Written only by
 * `php artisan psgc:import`.
 */
#[Fillable(['code', 'name', 'level', 'parent_code', 'city_code'])]
class PsgcArea extends Model
{
    public const REGION = 'Reg';

    public const PROVINCE = 'Prov';

    public const DISTRICT = 'Dist';

    public const CITY = 'City';

    public const MUNICIPALITY = 'Mun';

    public const SUB_MUNICIPALITY = 'SubMun';

    public const BARANGAY = 'Bgy';

    protected $primaryKey = 'code';

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = false;
}
