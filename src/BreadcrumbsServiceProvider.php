<?php

namespace Saucebase\Breadcrumbs;

use Illuminate\Contracts\Support\DeferrableProvider;
use Illuminate\Support\ServiceProvider;

class BreadcrumbsServiceProvider extends ServiceProvider implements DeferrableProvider
{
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
        // Once per app, not per provider instance: a deferred provider can be
        // instantiated twice for the same app, and a new app must load again.
        if ($this->app->bound('breadcrumbs.files-loaded')) {
            return;
        }

        $files = config('breadcrumbs.files');

        if (! $files) {
            return;
        }

        if ($files === base_path('routes/breadcrumbs.php') && ! is_file($files)) {
            return;
        }

        $this->app->instance('breadcrumbs.files-loaded', true);

        /** @noinspection PhpUnusedLocalVariableInspection */
        $breadcrumbs = $this->app->make(Manager::class);

        foreach ((array) $files as $file) {
            require $file;
        }
    }
}
