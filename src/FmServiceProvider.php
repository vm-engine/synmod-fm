<?php

declare(strict_types=1);

namespace VmEngine\Fm;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use VmEngine\Fm\Config\FmConfig;
use VmEngine\Fm\Console\Commands\FmSetup;
use VmEngine\Synapse\Traits\AutoRegistersComponents;
use VmEngine\Tenancy\Events\TenantActivated;

class FmServiceProvider extends ServiceProvider
{
    use AutoRegistersComponents;

    public function register(): void
    {
        $this->registerComponents();
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'fm');
        $this->loadTranslationsFrom(__DIR__.'/../lang', 'fm');
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        // Stored rows name the tenant's disk, so it must exist as soon as the tenant is active (requests, queued jobs).
        if (class_exists(TenantActivated::class)) {
            Event::listen(TenantActivated::class, static fn () => FmConfig::getDisk());
        }

        if ($this->app->runningInConsole()) {
            $this->commands([FmSetup::class]);
        }
    }
}
