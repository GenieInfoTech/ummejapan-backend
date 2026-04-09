<?php

namespace Botble\CarManager\Providers;

use Botble\Base\Facades\Assets;
use Illuminate\Support\ServiceProvider;

class AssetsServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->app['events']->listen('core.assets.js.begin', function (): void {
            Assets::addScriptsDirectly([
                'vendor/core/plugins/car-manager/js/store-revenue.js',
            ]);
        });
    }
}
