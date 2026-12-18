<?php

declare(strict_types=1);

namespace TAShanto\BdGeoInfo\Support;

/** @internal */
final class LocationIndex
{
    private array $locations = [];

    private array $byId = [];

    private array $byTerm = [];

    private array $coordinates = [];

    public function __construct(array $tree, array $offices)
    {
        $divisions = [];
        $districts = [];
        foreach ($tree['divisions'] as $division) {
            $divisions[$division['id']] = $division['name'];
            $divisionPath = [$division['name']];
            $this->add('division', $division, $divisionPath);

            foreach ($division['districts'] as $district) {
                $districts[$district['id']] = $district['name'];
                $districtPath = [...$divisionPath, $district['name']];
                $this->add('district', $district, $districtPath, $division['id']);

                foreach ($district['upazilas'] as $upazila) {
                    $upazilaPath = [...$districtPath, $upazila['name']];
                    $this->add('upazila', $upazila, $upazilaPath, $division['id'], $district['id']);

                    foreach ($upazila['unions'] as $union) {
                        $this->add(
                            'union', $union, [...$upazilaPath, $union['name']],
                            $division['id'], $district['id'], $upazila['id'],
                        );
                    }
                }
            }
        }

        foreach ($offices as $office) {
            $path = array_values(array_filter([
                $divisions[$office['division_id']] ?? null,
                $districts[$office['district_id']] ?? null,
                $office['upazila'],
                $office['postOffice'],
            ]));
            $area = [
                'id' => $office['postCode'],
                'name' => $office['postOffice'],
                'bn_name' => $office['postOffice'],
                'postCode' => $office['postCode'],
                'postOffice' => $office['postOffice'],
            ];
            $this->add('postcode', $area, $path, $office['division_id'], $office['district_id']);
        }
    }

    public function byId(string $type, string $id): ?array
    {
        return $this->byId[$type][$id] ?? null;
    }

    public function exact(string $type, string $term): array
    {
        return $this->byTerm[$type][$term] ?? [];
    }

    public function coordinateLocations(): array
    {
        return $this->coordinates;
    }

    public function search(string $term, ?array $types, ?string $division, ?string $district, int $limit): array
    {
        $matches = [];
        foreach ($this->locations as [$location, $terms]) {
            if (($types !== null && !in_array($location['type'], $types, true))
                || ($division !== null && !$this->inArea($location, 'division', $division))
                || ($district !== null && !$this->inArea($location, 'district', $district))) {
                continue;
            }

            $rank = $this->rank($terms, $term);
            if ($rank !== null) {
                $matches[] = [$location, $rank];
            }
        }

        usort($matches, static fn (array $a, array $b): int =>
            ($a[1] <=> $b[1])
            ?: (count($a[0]['path']) <=> count($b[0]['path']))
            ?: strcasecmp($a[0]['name'], $b[0]['name'])
        );

        return array_column(array_slice($matches, 0, $limit), 0);
    }

    private function add(
        string $type,
        array $area,
        array $path,
        ?string $divisionId = null,
        ?string $districtId = null,
        ?string $upazilaId = null,
    ): void {
        $location = [
            'id' => $area['id'],
            'type' => $type,
            'name' => $area['name'],
            'bn_name' => $area['bn_name'],
            'divisionId' => $divisionId,
            'districtId' => $districtId,
            'upazilaId' => $upazilaId,
            'postCode' => $area['postCode'] ?? null,
            'postOffice' => $area['postOffice'] ?? null,
            'latitude' => isset($area['lat']) ? (float) $area['lat'] : null,
            'longitude' => isset($area['long']) ? (float) $area['long'] : null,
            'path' => $path,
        ];

        $terms = array_unique(array_map(Names::alias(...), [$area['name'], $area['bn_name'], $area['id']]));
        $this->locations[] = [$location, $terms];
        $this->byId[$type][$area['id']] = $location;
        foreach ($terms as $term) {
            $this->byTerm[$type][$term][] = $location;
        }

        if ($location['latitude'] !== null && $location['longitude'] !== null) {
            $this->coordinates[] = $location;
        }
    }

    private function inArea(array $location, string $type, string $id): bool
    {
        return $location[$type . 'Id'] === $id
            || ($location['type'] === $type && $location['id'] === $id);
    }

    private function rank(array $terms, string $query): ?int
    {
        if (in_array($query, $terms, true)) {
            return 0;
        }

        $rank = null;
        foreach ($terms as $term) {
            if (str_starts_with($term, $query)) {
                return 1;
            }
            if (str_contains($term, $query)) {
                $rank = 2;
            }
        }

        return $rank;
    }
}
