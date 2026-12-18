<?php

declare(strict_types=1);

namespace TAShanto\BdGeoInfo;

use TAShanto\BdGeoInfo\Support\Dataset;
use TAShanto\BdGeoInfo\Support\LocationIndex;
use TAShanto\BdGeoInfo\Support\Names;
use TAShanto\BdGeoInfo\Support\Places;

final class GeoInfo
{
    public const PLACES_ATTRIBUTION = 'Place names and coordinates from GeoNames (https://www.geonames.org/), CC BY 4.0, supplemented by the upstream bd-geo-info project. Some Bangla names are transliterated.';

    private readonly Dataset $data;

    private ?LocationIndex $index = null;

    public function __construct()
    {
        $this->data = new Dataset();
    }

    /** @return list<array{id: string, name: string, bn_name: string, lat: string, long: string, url: string}> */
    public function getDivisions(): array
    {
        return $this->data->read('bd-divisions')['divisions'];
    }

    /** Returns every district if the division ID is omitted. */
    public function getDistricts(?string $divisionId = null): array
    {
        $districts = $this->data->read('bd-districts')['districts'];

        if ($divisionId === null) {
            return $districts;
        }

        return array_values(array_filter(
            $districts,
            static fn (array $district): bool => $district['division_id'] === $divisionId,
        ));
    }

    public function getUpazilas(string $districtId): array
    {
        return $this->data->read('bd-upazilas')[$districtId] ?? [];
    }

    public function getUnions(string $upazilaId): array
    {
        return $this->data->read('unions')[$upazilaId] ?? [];
    }

    /** @return list<array{value: string, label: string}> */
    public function options(array $areas, string $language = 'en'): array
    {
        return array_values(array_map(
            static fn (array $area): array => [
                'value' => $area['id'],
                'label' => $language === 'bn' ? $area['bn_name'] : $area['name'],
            ],
            $areas,
        ));
    }

    /** Filters offices by division ID, district ID or name, upazila name, and code. */
    public function getPostCodes(
        ?string $divisionId = null,
        ?string $district = null,
        ?string $upazila = null,
        ?string $postCode = null,
    ): array {
        $offices = $this->data->read('bd-postcodes')['postcodes'];
        if ($divisionId === null && $district === null && $upazila === null && $postCode === null) {
            return $offices;
        }

        $districtQuery = $district === null ? null : Names::alias($district);
        $districtIds = [];
        if ($districtQuery !== null) {
            foreach ($this->getDistricts() as $area) {
                if (in_array($districtQuery, [$area['id'], Names::alias($area['name']), Names::alias($area['bn_name'])], true)) {
                    $districtIds[] = $area['id'];
                }
            }
        }
        $upazilaQuery = $upazila === null ? null : Names::fold($upazila);

        return array_values(array_filter($offices, static fn (array $office): bool =>
            ($divisionId === null || $office['division_id'] === $divisionId)
            && ($districtQuery === null || in_array($office['district_id'], $districtIds, true))
            && ($upazilaQuery === null || Names::fold($office['upazila']) === $upazilaQuery)
            && ($postCode === null || $office['postCode'] === $postCode)
        ));
    }

    /** Checks the four-digit postal code format. */
    public function validatePostCode(string $postCode): bool
    {
        return preg_match('/\A[0-9]{4}\z/', $postCode) === 1;
    }

    /** @return array{divisions: list<array>} */
    public function getLocationTree(): array
    {
        $divisions = $this->getDivisions();
        foreach ($divisions as &$division) {
            $division['districts'] = $this->getDistricts($division['id']);
            foreach ($division['districts'] as &$district) {
                $district['upazilas'] = $this->getUpazilas($district['id']);
                foreach ($district['upazilas'] as &$upazila) {
                    $upazila['unions'] = $this->getUnions($upazila['id']);
                }
                unset($upazila);
            }
            unset($district);
        }
        unset($division);

        return ['divisions' => $divisions];
    }

    public function normalizeLocationQuery(string $query): string
    {
        return Names::normalize($query);
    }

    /** @param list<string>|null $types Location types: division, district, upazila, union, postcode. */
    public function searchLocations(
        string $query,
        ?array $types = null,
        ?string $divisionId = null,
        ?string $districtId = null,
        int $limit = 20,
    ): array {
        $normalized = Names::alias($query);

        if ($normalized === '' || $limit <= 0) {
            return [];
        }

        return $this->index()->search($normalized, $types, $divisionId, $districtId, $limit);
    }

    public function findLocation(string $query, ?array $types = null): ?array
    {
        return $this->searchLocations($query, $types, limit: 1)[0] ?? null;
    }

    /** @return list<array{name: string, bn_name: string, kind: string, latitude: float, longitude: float, district_id: string, upazila_id: ?string}> */
    public function getPlaces(
        ?string $query = null,
        ?string $upazilaId = null,
        ?string $districtId = null,
        ?string $kind = null,
        int $limit = 50,
    ): array {
        if ($limit <= 0) {
            return [];
        }

        $normalized = Names::fold($query ?? '');
        if ($query !== null && trim($query) !== '' && $normalized === '') {
            return [];
        }

        return Places::search(
            $this->data->read('bd-places'),
            $this->data->read('bd-upazilas'),
            $normalized,
            $upazilaId,
            $districtId,
            $kind,
            min($limit, 500),
        );
    }

    /**
     * Formats a partial or complete address from administrative IDs.
     *
     * @param array{division?: ?string, district?: ?string, upazila?: ?string, union?: ?string, postCode?: ?string, street?: ?string} $address
     */
    public function formatAddress(array $address, string $language = 'en'): string
    {
        $areas = [];
        $selected = null;
        foreach (['division', 'district', 'upazila', 'union'] as $type) {
            $id = $address[$type] ?? null;
            if ($id === null || $id === '') {
                continue;
            }

            $area = $this->index()->byId($type, (string) $id);
            if ($area === null || !$this->matchesParent($area, $selected)) {
                return '';
            }

            $selected = $area;
            $areas[$type] = $area[$language === 'bn' ? 'bn_name' : 'name'];
        }

        $districtAndCode = implode('-', array_filter([
            $areas['district'] ?? '',
            trim((string) ($address['postCode'] ?? '')),
        ], static fn (string $part): bool => $part !== ''));

        return implode(', ', array_filter([
            trim((string) ($address['street'] ?? '')),
            $areas['union'] ?? '',
            $areas['upazila'] ?? '',
            $districtAndCode,
            $areas['division'] ?? '',
        ], static fn (string $part): bool => $part !== ''));
    }

    /**
     * Validates exact area names or IDs, their hierarchy, and the postal code.
     *
     * @return array{valid: bool, errors: array<string, string>}
     */
    public function validateAddress(array $address): array
    {
        $errors = [];
        $selected = null;
        foreach (['division', 'district', 'upazila', 'union'] as $type) {
            $value = trim((string) ($address[$type] ?? ''));
            if ($value === '') {
                continue;
            }

            $candidates = $this->index()->exact($type, Names::alias($value));
            if ($candidates === []) {
                $errors[$type] = "Unknown {$type}: {$value}";
                continue;
            }

            $matches = array_filter(
                $candidates,
                fn (array $candidate): bool => $this->matchesParent($candidate, $selected),
            );
            if ($matches === []) {
                $errors[$type] = "The {$type} does not belong to {$selected['name']}";
                continue;
            }

            $selected = reset($matches);
        }

        $code = (string) ($address['postCode'] ?? '');
        if (trim($code) !== '') {
            $error = $this->postCodeError($code, $selected);
            if ($error !== null) {
                $errors['postCode'] = $error;
            }
        }

        return ['valid' => $errors === [], 'errors' => $errors];
    }

    /** Great-circle distance in kilometers between decimal-degree coordinates. */
    public function distanceBetween(array $a, array $b): float
    {
        $latitude = sin(deg2rad($b['latitude'] - $a['latitude']) / 2);
        $longitude = sin(deg2rad($b['longitude'] - $a['longitude']) / 2);
        $arc = $latitude ** 2
            + cos(deg2rad($a['latitude'])) * cos(deg2rad($b['latitude'])) * $longitude ** 2;

        return 12742 * asin(sqrt(max(0.0, min(1.0, $arc))));
    }

    /** Finds the nearest representative district or division coordinate. */
    public function findNearestLocation(array $coordinates, array $types = ['division', 'district']): ?array
    {
        if (!is_finite($coordinates['latitude']) || !is_finite($coordinates['longitude'])
            || abs($coordinates['latitude']) > 90 || abs($coordinates['longitude']) > 180) {
            return null;
        }

        $nearest = null;
        $best = INF;
        foreach ($this->index()->coordinateLocations() as $area) {
            if (!in_array($area['type'], $types, true)) {
                continue;
            }

            $distance = $this->distanceBetween($coordinates, $area);
            if ($distance < $best) {
                $best = $distance;
                $nearest = $area;
            }
        }

        return $nearest;
    }

    private function index(): LocationIndex
    {
        return $this->index ??= new LocationIndex($this->getLocationTree(), $this->getPostCodes());
    }

    private function matchesParent(array $area, ?array $parent): bool
    {
        if ($parent === null) {
            return true;
        }

        return $area[$parent['type'] . 'Id'] === $parent['id'];
    }

    private function postCodeError(string $code, ?array $selected): ?string
    {
        if (!$this->validatePostCode($code)) {
            return 'Postcode must contain exactly 4 digits';
        }

        if ($this->getPostCodes(postCode: $code) === []) {
            return "Unknown postcode: {$code}";
        }

        $division = ($selected['type'] ?? null) === 'division' ? $selected['id'] : ($selected['divisionId'] ?? null);
        $district = ($selected['type'] ?? null) === 'district' ? $selected['id'] : ($selected['districtId'] ?? null);
        if ($this->getPostCodes(divisionId: $division, district: $district, postCode: $code) === []) {
            return 'Postcode does not belong to the selected area';
        }

        return null;
    }
}
