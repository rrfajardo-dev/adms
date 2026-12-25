<?php

namespace App\Support;

use App\Models\Barangay;
use App\Models\City;
use App\Models\Municipality;
use App\Models\Province;
use App\Models\Region;
use App\Models\SpecialArea;
use App\Models\SubMunicipality;
use Illuminate\Validation\Validator;

/**
 * Resolves the applicant address cascade against the PSGC tables:
 * region -> province / special area / independent city -> city or municipality
 * -> sub-municipality (City of Manila) -> barangay.
 */
class ApplicantLocation
{
    public const INDEPENDENT = 'independent';

    /** @return array<string, mixed> */
    public static function emptyColumns(): array
    {
        return [
            'region_id'            => null,
            'province_id'          => null,
            'special_area_id'      => null,
            'municipality_id'      => null,
            'city_id'              => null,
            'sub_municipality_id'  => null,
            'barangay_id'          => null,
            'muni'                 => null,
            'province'             => null,
        ];
    }

    public static function provinceAreaValue(?int $provinceId, ?int $specialAreaId, ?int $regionId, ?int $cityId, ?int $municipalityId): ?string
    {
        if ($provinceId) {
            return 'p-'.$provinceId;
        }

        if ($specialAreaId) {
            return 's-'.$specialAreaId;
        }

        if ($regionId && ($cityId || $municipalityId)) {
            return self::INDEPENDENT;
        }

        return null;
    }

    public static function localityValue(?int $cityId, ?int $municipalityId): ?string
    {
        if ($cityId) {
            return 'c-'.$cityId;
        }

        if ($municipalityId) {
            return 'm-'.$municipalityId;
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public static function columnsFrom(array $input): array
    {
        $regionId = self::intOrNull($input['region_id'] ?? null);
        $provinceArea = $input['province_area'] ?? null;
        $locality = $input['locality'] ?? null;
        $subMunicipalityId = self::intOrNull($input['sub_municipality_id'] ?? null);
        $barangayId = self::intOrNull($input['barangay_id'] ?? null);

        if (! $regionId && ! $provinceArea && ! $locality && ! $subMunicipalityId && ! $barangayId) {
            return self::emptyColumns();
        }

        [$provinceId, $specialAreaId] = self::splitProvinceArea(is_string($provinceArea) ? $provinceArea : null);
        [$cityId, $municipalityId] = self::splitLocality(is_string($locality) ? $locality : null);

        $city = $cityId ? City::find($cityId) : null;
        $municipality = $municipalityId ? Municipality::find($municipalityId) : null;
        $province = $provinceId ? Province::find($provinceId) : null;
        $specialArea = $specialAreaId ? SpecialArea::find($specialAreaId) : null;

        return [
            'region_id'           => $regionId,
            'province_id'         => $provinceId,
            'special_area_id'     => $specialAreaId,
            'municipality_id'     => $municipalityId,
            'city_id'             => $cityId,
            'sub_municipality_id' => $subMunicipalityId,
            'barangay_id'         => $barangayId,
            'muni'                => $city?->name ?? $municipality?->name,
            'province'            => $province?->name ?? $specialArea?->name,
        ];
    }

    /** @param  array<string, mixed>  $input */
    public static function validate(Validator $validator, array $input): void
    {
        $regionId = self::intOrNull($input['region_id'] ?? null);
        $provinceArea = $input['province_area'] ?? null;
        $locality = $input['locality'] ?? null;
        $subMunicipalityId = self::intOrNull($input['sub_municipality_id'] ?? null);
        $barangayId = self::intOrNull($input['barangay_id'] ?? null);

        if (! $regionId && ! $provinceArea && ! $locality && ! $subMunicipalityId && ! $barangayId) {
            return;
        }

        if (! $regionId || ! Region::whereKey($regionId)->exists()) {
            $validator->errors()->add('region_id', 'Select a region.');

            return;
        }

        if (! is_string($provinceArea) || $provinceArea === '') {
            $validator->errors()->add('province_area', 'Select a province or area.');

            return;
        }

        [$provinceId, $specialAreaId] = self::splitProvinceArea($provinceArea);

        if ($provinceArea !== self::INDEPENDENT && ! $provinceId && ! $specialAreaId) {
            $validator->errors()->add('province_area', 'Select a valid province or area.');

            return;
        }

        if ($provinceId) {
            $province = Province::find($provinceId);
            if (! $province || (int) $province->region_id !== $regionId) {
                $validator->errors()->add('province_area', 'The selected province does not belong to the selected region.');

                return;
            }
        }

        if ($specialAreaId) {
            $specialArea = SpecialArea::find($specialAreaId);
            if (! $specialArea || (int) $specialArea->region_id !== $regionId) {
                $validator->errors()->add('province_area', 'The selected area does not belong to the selected region.');

                return;
            }
        }

        if ($provinceArea === self::INDEPENDENT && ! self::regionHasIndependentLocalities($regionId)) {
            $validator->errors()->add('province_area', 'This region has no independent city or municipality.');

            return;
        }

        if (! is_string($locality) || $locality === '') {
            $validator->errors()->add('locality', 'Select a city or municipality.');

            return;
        }

        [$cityId, $municipalityId] = self::splitLocality($locality);

        if (! $cityId && ! $municipalityId) {
            $validator->errors()->add('locality', 'Select a valid city or municipality.');

            return;
        }

        $place = $cityId ? City::find($cityId) : Municipality::find($municipalityId);

        if (! $place || (int) $place->region_id !== $regionId) {
            $validator->errors()->add('locality', 'The selected city or municipality does not belong to the selected region.');

            return;
        }

        if ($provinceId && (int) $place->province_id !== $provinceId) {
            $validator->errors()->add('locality', 'The selected city or municipality does not belong to the selected province.');

            return;
        }

        if ($specialAreaId && (int) $place->special_area_id !== $specialAreaId) {
            $validator->errors()->add('locality', 'The selected city or municipality does not belong to the selected area.');

            return;
        }

        if ($provinceArea === self::INDEPENDENT && ($place->province_id || $place->special_area_id)) {
            $validator->errors()->add('locality', 'The selected city or municipality is not an independent locality.');

            return;
        }

        $cityHasDistricts = $cityId && SubMunicipality::where('city_id', $cityId)->exists();

        if ($cityHasDistricts && ! $subMunicipalityId) {
            $validator->errors()->add('sub_municipality_id', 'Select a district.');

            return;
        }

        if ($subMunicipalityId) {
            $district = SubMunicipality::find($subMunicipalityId);
            if (! $cityId || ! $district || (int) $district->city_id !== $cityId) {
                $validator->errors()->add('sub_municipality_id', 'The selected district does not belong to the selected city.');

                return;
            }
        }

        if (! $barangayId) {
            return;
        }

        $barangay = Barangay::find($barangayId);

        if (! $barangay) {
            $validator->errors()->add('barangay_id', 'Select a valid barangay.');

            return;
        }

        $matches = $subMunicipalityId
            ? (int) $barangay->sub_municipality_id === $subMunicipalityId
            : ($cityId
                ? (int) $barangay->city_id === $cityId
                : (int) $barangay->municipality_id === $municipalityId);

        if (! $matches) {
            $validator->errors()->add('barangay_id', 'The selected barangay does not belong to the selected city, municipality, or district.');
        }
    }

    public static function regionHasIndependentLocalities(int $regionId): bool
    {
        return City::where('region_id', $regionId)->whereNull('province_id')->whereNull('special_area_id')->exists()
            || Municipality::where('region_id', $regionId)->whereNull('province_id')->whereNull('special_area_id')->exists();
    }

    /** @return array{0: ?int, 1: ?int} */
    private static function splitProvinceArea(?string $value): array
    {
        if (is_string($value) && preg_match('/^p-(\d+)$/', $value, $matches)) {
            return [(int) $matches[1], null];
        }

        if (is_string($value) && preg_match('/^s-(\d+)$/', $value, $matches)) {
            return [null, (int) $matches[1]];
        }

        return [null, null];
    }

    /** @return array{0: ?int, 1: ?int} */
    private static function splitLocality(?string $value): array
    {
        if (is_string($value) && preg_match('/^c-(\d+)$/', $value, $matches)) {
            return [(int) $matches[1], null];
        }

        if (is_string($value) && preg_match('/^m-(\d+)$/', $value, $matches)) {
            return [null, (int) $matches[1]];
        }

        return [null, null];
    }

    private static function intOrNull(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (int) $value;
    }
}
