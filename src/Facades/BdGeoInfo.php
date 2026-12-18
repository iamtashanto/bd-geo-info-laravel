<?php

declare(strict_types=1);

namespace TAShanto\BdGeoInfo\Facades;

use Illuminate\Support\Facades\Facade;
use TAShanto\BdGeoInfo\GeoInfo;

/**
 * @method static array getDivisions()
 * @method static array getDistricts(?string $divisionId = null)
 * @method static array getUpazilas(string $districtId)
 * @method static array getUnions(string $upazilaId)
 * @method static array options(array $areas, string $language = 'en')
 * @method static array getPostCodes(?string $divisionId = null, ?string $district = null, ?string $upazila = null, ?string $postCode = null)
 * @method static bool validatePostCode(string $postCode)
 * @method static array getLocationTree()
 * @method static string normalizeLocationQuery(string $query)
 * @method static array searchLocations(string $query, ?array $types = null, ?string $divisionId = null, ?string $districtId = null, int $limit = 20)
 * @method static ?array findLocation(string $query, ?array $types = null)
 * @method static array getPlaces(?string $query = null, ?string $upazilaId = null, ?string $districtId = null, ?string $kind = null, int $limit = 50)
 * @method static string formatAddress(array $address, string $language = 'en')
 * @method static array validateAddress(array $address)
 * @method static float distanceBetween(array $a, array $b)
 * @method static ?array findNearestLocation(array $coordinates, array $types = ['division', 'district'])
 *
 * @see GeoInfo
 */
final class BdGeoInfo extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return GeoInfo::class;
    }
}
