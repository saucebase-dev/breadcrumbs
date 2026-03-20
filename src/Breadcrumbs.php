<?php

namespace Saucebase\Breadcrumbs;

use Illuminate\Support\Facades\Facade;

/**
 * Breadcrumbs facade — allows easy access to the Manager instance.
 *
 * @method static void for(string $name, callable $callback)
 * @method static void before(callable $callback)
 * @method static void after(callable $callback)
 * @method static bool exists(?string $name = null)
 * @method static \Illuminate\Support\Collection generate(?string $name = null, ...$params)
 * @method static object|null current()
 * @method static void setCurrentRoute(string $name, ...$params)
 * @method static void clearCurrentRoute()
 * @mixin \Illuminate\Support\Traits\Macroable
 *
 * @see \Saucebase\Breadcrumbs\Manager
 */
class Breadcrumbs extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return Manager::class;
    }
}
