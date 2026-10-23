<?php

namespace App\Http\Controllers\Admission;

use App\Admission\Places;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The address lists, one step at a time, for the admission form.
 *
 * Asked as the parent picks: with nothing, the regions; with a region, its
 * provinces; with a province too, its cities; with a city, its barangays.
 * Read straight from the PSA's list, which every school shares.
 */
class PlaceController extends Controller
{
    public function __invoke(Request $request, Places $places): JsonResponse
    {
        $region = $request->string('region')->toString();
        $province = $request->string('province')->toString();
        $city = $request->string('city')->toString();

        $listed = match (true) {
            $city !== '' => $places->barangays($city),
            $region !== '' && $province !== '' => $places->cities($region, $province),
            $region !== '' => $places->provinces($region),
            default => $places->regions(),
        };

        return response()->json(['places' => $listed]);
    }
}
