<?php

namespace App\Http\Controllers\Applicant;

use App\Http\Controllers\Controller;
use App\Models\Barangay;
use App\Models\City;
use App\Models\Municipality;
use App\Models\Province;
use App\Models\Region;
use App\Models\SpecialArea;
use App\Models\SubMunicipality;
use App\Support\ApplicantLocation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LocationController extends Controller
{
    public function provinces(Request $request): JsonResponse
    {
        $regionId = $request->integer('region_id');

        if (! $regionId || ! Region::whereKey($regionId)->exists()) {
            return response()->json(['results' => []]);
        }

        $results = Province::where('region_id', $regionId)
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (Province $province) => ['id' => 'p-'.$province->id, 'text' => $province->name])
            ->values();

        $areas = SpecialArea::where('region_id', $regionId)
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (SpecialArea $area) => ['id' => 's-'.$area->id, 'text' => $area->name]);

        $results = $results->concat($areas)->values();

        if (ApplicantLocation::regionHasIndependentLocalities($regionId)) {
            $label = Province::where('region_id', $regionId)->exists()
                ? 'Independent city / municipality'
                : 'City / municipality';

            $results->push(['id' => ApplicantLocation::INDEPENDENT, 'text' => $label]);
        }

        return response()->json(['results' => $results]);
    }

    public function localities(Request $request): JsonResponse
    {
        $regionId = $request->integer('region_id');
        $provinceArea = (string) $request->query('province_area');

        if (! $regionId || $provinceArea === '') {
            return response()->json(['results' => []]);
        }

        $cities = City::query()->where('region_id', $regionId);
        $municipalities = Municipality::query()->where('region_id', $regionId);

        if (preg_match('/^p-(\d+)$/', $provinceArea, $matches)) {
            $cities->where('province_id', (int) $matches[1]);
            $municipalities->where('province_id', (int) $matches[1]);
        } elseif (preg_match('/^s-(\d+)$/', $provinceArea, $matches)) {
            $cities->where('special_area_id', (int) $matches[1]);
            $municipalities->where('special_area_id', (int) $matches[1]);
        } elseif ($provinceArea === ApplicantLocation::INDEPENDENT) {
            $cities->whereNull('province_id')->whereNull('special_area_id');
            $municipalities->whereNull('province_id')->whereNull('special_area_id');
        } else {
            return response()->json(['results' => []]);
        }

        $cityOptions = $cities->orderBy('name')->get(['id', 'name'])
            ->map(fn (City $city) => ['id' => 'c-'.$city->id, 'text' => $city->name])
            ->values();

        $municipalityOptions = $municipalities->orderBy('name')->get(['id', 'name'])
            ->map(fn (Municipality $municipality) => ['id' => 'm-'.$municipality->id, 'text' => $municipality->name])
            ->values();

        $results = [];

        if ($cityOptions->isNotEmpty()) {
            $results[] = ['text' => 'Cities', 'children' => $cityOptions];
        }

        if ($municipalityOptions->isNotEmpty()) {
            $results[] = ['text' => 'Municipalities', 'children' => $municipalityOptions];
        }

        return response()->json(['results' => $results]);
    }

    public function subMunicipalities(Request $request): JsonResponse
    {
        $cityId = $request->integer('city_id');

        $results = $cityId
            ? SubMunicipality::where('city_id', $cityId)->orderBy('name')->get(['id', 'name'])
                ->map(fn (SubMunicipality $district) => ['id' => $district->id, 'text' => $district->name])
                ->values()
            : collect();

        return response()->json([
            'required' => $results->isNotEmpty(),
            'results'  => $results,
        ]);
    }

    public function barangays(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('q', ''));
        $query = Barangay::query()->orderBy('name');

        if ($request->filled('sub_municipality_id')) {
            $query->where('sub_municipality_id', $request->integer('sub_municipality_id'));
        } elseif ($request->filled('city_id')) {
            $query->where('city_id', $request->integer('city_id'));
        } elseif ($request->filled('municipality_id')) {
            $query->where('municipality_id', $request->integer('municipality_id'));
        } else {
            return response()->json(['results' => []]);
        }

        if ($search !== '') {
            $like = '%'.addcslashes($search, '%_\\').'%';
            $query->where(fn ($q) => $q->where('name', 'like', $like)->orWhere('old_name', 'like', $like));
        }

        $results = $query->limit(40)->get(['id', 'name'])
            ->map(fn (Barangay $barangay) => ['id' => $barangay->id, 'text' => $barangay->name])
            ->values();

        return response()->json(['results' => $results]);
    }
}
