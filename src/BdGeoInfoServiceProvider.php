<?php

declare(strict_types=1);

namespace TAShanto\BdGeoInfo;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;
use TAShanto\BdGeoInfo\View\Components\AddressFields;

final class BdGeoInfoServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(GeoInfo::class);
    }

    public function boot(): void
    {
        Blade::component('bd-geo-address', AddressFields::class);
        $this->loadViewsFrom(__DIR__ . '/../resources/views', 'bd-geo-info');

        $this->publishes([
            __DIR__ . '/../resources/js/address.js' => public_path('vendor/bd-geo-info/address.js'),
        ], 'bd-geo-info-assets');
    }
}
