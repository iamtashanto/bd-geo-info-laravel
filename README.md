# BD Geo Info for PHP and Laravel

Offline Bangladesh geography in Bangla and English. The package includes the full [bd-geo-info npm 5.3.2](https://www.npmjs.com/package/bd-geo-info/v/5.3.2) data snapshot, with administrative areas, postal offices, named places, address validation, and geospatial lookup.

```sh
composer require iamtashanto/bd-geo-info-laravel
```

Supports PHP 8.2+ and Laravel 12 or 13, subject to each Laravel version's PHP requirements. Laravel auto-discovers the provider and facade. In a standalone PHP project, load Composer's autoloader and instantiate `GeoInfo`.

```php
use TAShanto\BdGeoInfo\GeoInfo;

$geo = new GeoInfo(); // In Laravel, inject GeoInfo or call app(GeoInfo::class).
$dhaka = $geo->findLocation('ঢাকা', types: ['district']);
$upazilas = $geo->options($geo->getUpazilas($dhaka['id']), 'bn');
$offices = $geo->getPostCodes(district: $dhaka['id'], postCode: '1205');
$beaches = $geo->getPlaces(query: 'কুয়াকাটা', kind: 'BEACH');
```

[Official packages and examples](https://bdgeoinfo.tashanto.com/packages) · [Data and downloads](https://bdgeoinfo.tashanto.com/data)

## Lookups and address utilities

| Method | Behavior |
| --- | --- |
| `getDivisions()`, `getDistricts($divisionId = null)` | List divisions and districts. |
| `getUpazilas($districtId)`, `getUnions($upazilaId)` | Traverse the next administrative level by upstream ID. |
| `options($areas, $language = 'en')` | Produce `value` and `label` pairs in English or Bangla for forms. |
| `getPostCodes($divisionId, $district, $upazila, $postCode)` | Filter postal offices by division ID, district ID or name, upazila name, or code. All filters are optional. |
| `searchLocations($query, $types, $divisionId, $districtId, $limit)`, `findLocation($query, $types)` | Search names, IDs, and postcodes, with alias matching and exact, prefix, and substring ranking. |
| `getPlaces($query, $upazilaId, $districtId, $kind, $limit)` | Find villages, towns, markets, islands, beaches, and areas. |
| `getLocationTree()` | Read the division → district → upazila → union hierarchy. |
| `formatAddress($address, $language = 'en')` | Format a complete or partial address using administrative IDs. |
| `validateAddress($address)`, `validatePostCode($code)` | Validate an address and its hierarchy, or check the four-digit postal code format. |
| `distanceBetween($a, $b)`, `findNearestLocation($coordinates, $types)` | Calculate kilometers between latitude/longitude pairs or find a representative area nearby. |

Use the Laravel facade anywhere the application container is active.

```php
use TAShanto\BdGeoInfo\Facades\BdGeoInfo;

$address = [
    'division' => '2',
    'district' => '1',
    'upazila' => '1',
    'union' => '1',
    'postCode' => '3530',
    'street' => 'Road 27',
];

$result = BdGeoInfo::validateAddress($address);
$formatted = BdGeoInfo::formatAddress($address, 'bn');
```

## Blade components

Publish the JavaScript asset when using the interactive Blade components.

```sh
php artisan vendor:publish --tag=bd-geo-info-assets
```

Include it once in your layout. Add the fieldset inside your own form. The submitted address contains IDs and can be passed directly to `validateAddress()` and `formatAddress()`. The component also accepts `show-union`, `show-post-code`, and `show-street` flags.

```blade
<script src="{{ asset('vendor/bd-geo-info/address.js') }}" defer></script>

<x-bd-geo-address language="bn" :values="old('address', [])" />
```

The location search component queries a same-origin JSON endpoint that you define. It submits the selected upstream ID and emits a `bd-geo:selected` DOM event with the complete record.

```blade
<x-bd-geo-info::location-search :endpoint="route('locations.search')" language="bn" />
```

```php
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use TAShanto\BdGeoInfo\GeoInfo;

Route::get('/locations/search', function (Request $request, GeoInfo $geo) {
    return $geo->searchLocations($request->string('q')->limit(120, '')->toString(), limit: 8);
})->middleware('throttle:60,1')->name('locations.search');
```

## Data and attribution

See the [December 2026 data audit](https://github.com/iamtashanto/bd-geo-info/blob/main/audit/2026-12-18.md) for sources, corrections and known coverage gaps.

The packaged snapshot includes 8 divisions, 64 districts, 610 subdistrict records, including 503 official upazilas, 4,568 unions, 1,355 postal entries, and 49,831 named places. IDs come from the npm dataset. Postal office names are retained in their source language.

Place names and coordinates include [GeoNames](https://www.geonames.org/) data under [CC BY 4.0](https://creativecommons.org/licenses/by/4.0/) plus curated additions from bd-geo-info. Credit GeoNames when displaying places. Some Bangla place names were transliterated. The package code uses the MIT license.

## Development

Run `composer install`, `composer validate --strict`, and `composer test`. GitHub Actions exercises Laravel 12 and 13 across PHP versions. Update the files in `resources/data` from the matching npm package's `src/data` snapshot and re-run the tests.
