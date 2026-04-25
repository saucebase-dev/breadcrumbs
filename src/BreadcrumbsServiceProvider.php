<?php

namespace Saucebase\Breadcrumbs;

use Illuminate\Contracts\Support\DeferrableProvider;
use Illuminate\Support\ServiceProvider;

class BreadcrumbsServiceProvider extends ServiceProvider implements DeferrableProvider
{
    private bool $breadcrumbsRegistered = false;

    public function provides(): array
    {
        return [Manager::class];
    }

    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/breadcrumbs.php', 'breadcrumbs');

        $this->app->singleton(Manager::class);

        $this->app->bind(Generator::class);
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__.'/../config/breadcrumbs.php' => config_path('breadcrumbs.php'),
        ], 'breadcrumbs-config');

        $this->registerBreadcrumbs();
    }

    public function registerBreadcrumbs(): void
    {
        if ($this->breadcrumbsRegistered) {
            return;
        }

        $this->breadcrumbsRegistered = true;

        $files = config('breadcrumbs.files');

        if (! $files) {
            return;
        }

        if ($files === base_path('routes/breadcrumbs.php') && ! is_file($files)) {
            return;
        }

        /** @noinspection PhpUnusedLocalVariableInspection */
        $breadcrumbs = $this->app->make(Manager::class);

        foreach ((array) $files as $file) {
            require_once $file;
        }
    }
}
