<?php

declare(strict_types=1);

namespace TAShanto\BdGeoInfo\Tests;

use Illuminate\Support\Facades\Blade;
use Orchestra\Testbench\TestCase;
use TAShanto\BdGeoInfo\BdGeoInfoServiceProvider;
use TAShanto\BdGeoInfo\Facades\BdGeoInfo;
use TAShanto\BdGeoInfo\GeoInfo;

final class LaravelTest extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return [BdGeoInfoServiceProvider::class];
    }

    public function test_container_and_facade_use_the_same_service(): void
    {
        $service = $this->app->make(GeoInfo::class);

        self::assertSame($service, $this->app->make(GeoInfo::class));
        self::assertSame($service, BdGeoInfo::getFacadeRoot());
        self::assertCount(8, BdGeoInfo::getDivisions());
    }

    public function test_blade_renders_bangla_fields_and_preserves_initial_selection(): void
    {
        $html = Blade::render(
            '<x-bd-geo-address language="bn" :values="$values" :show-union="false" />',
            ['values' => ['division' => '2', 'district' => '1', 'upazila' => '1', 'postCode' => '3530']],
        );

        self::assertStringContainsString('বিভাগ', $html);
        self::assertStringContainsString('name="address[district]"', $html);
        self::assertStringContainsString('value="3530" selected', $html);
        self::assertStringNotContainsString('name="address[union]"', $html);
        self::assertStringContainsString('data-bd-geo-options', $html);
    }

    public function test_asset_is_published_under_its_own_tag(): void
    {
        $paths = BdGeoInfoServiceProvider::pathsToPublish(BdGeoInfoServiceProvider::class, 'bd-geo-info-assets');

        self::assertCount(1, $paths);
        self::assertSame(public_path('vendor/bd-geo-info/address.js'), reset($paths));
        self::assertFileExists(key($paths));
    }
}
