<?php

declare(strict_types=1);

namespace TAShanto\BdGeoInfo\Support;

use Generator;

/** @internal */
final class Places
{
    public static function search(
        array $dataset,
        array $upazilasByDistrict,
        string $query,
        ?string $upazilaId,
        ?string $districtId,
        ?string $kind,
        int $limit,
    ): array {
        $matches = [];
        $kind = $kind === null ? null : strtoupper($kind);

        foreach (self::groups($dataset, $upazilasByDistrict, $upazilaId, $districtId) as [$district, $upazila, $rows]) {
            foreach ($rows as [$name, $bangla, $type, $latitude, $longitude]) {
                if ($kind !== null && $kind !== $type) {
                    continue;
                }

                $rank = $query === '' ? 0 : self::rank($name, $bangla, $query);
                if ($rank === null) {
                    continue;
                }

                $matches[] = [
                    'place' => [
                        'name' => $name,
                        'bn_name' => $bangla === '' ? $name : $bangla,
                        'kind' => $type,
                        'latitude' => (float) $latitude,
                        'longitude' => (float) $longitude,
                        'district_id' => $district,
                        'upazila_id' => $upazila,
                    ],
                    'rank' => $rank,
                    'length' => mb_strlen($name, 'UTF-8'),
                ];
            }
        }

        usort($matches, static fn (array $a, array $b): int =>
            ($a['rank'] <=> $b['rank'])
            ?: ($a['length'] <=> $b['length'])
            ?: strcasecmp($a['place']['name'], $b['place']['name'])
        );

        return array_column(array_slice($matches, 0, $limit), 'place');
    }

    private static function groups(array $dataset, array $upazilasByDistrict, ?string $upazilaId, ?string $districtId): Generator
    {
        $districts = $districtId === null
            ? $upazilasByDistrict
            : [$districtId => $upazilasByDistrict[$districtId] ?? []];

        foreach ($districts as $district => $upazilas) {
            foreach ($upazilas as $upazila) {
                $id = $upazila['id'];
                if ($upazilaId === null || $upazilaId === $id) {
                    yield [(string) $district, $id, $dataset['byUpazila'][$id] ?? []];
                }
            }
        }

        if ($upazilaId === null) {
            foreach ($dataset['byDistrict'] as $district => $rows) {
                if ($districtId === null || (string) $district === $districtId) {
                    yield [(string) $district, null, $rows];
                }
            }
        }
    }

    private static function rank(string $name, string $bangla, string $query): ?int
    {
        $english = Names::fold($name);
        $bangla = Names::fold($bangla);
        if ($english === $query || $bangla === $query) {
            return 0;
        }
        if (str_starts_with($english, $query) || str_starts_with($bangla, $query)) {
            return 1;
        }

        return str_contains($english, $query) || str_contains($bangla, $query) ? 2 : null;
    }
}
