<?php

namespace Saucebase\Breadcrumbs\Exceptions;

use Illuminate\Routing\Route;
use Illuminate\Support\Arr;

/**
 * Exception thrown if the user attempts to render breadcrumbs for the current route
 * but the current route doesn't have a name.
 */
class UnnamedRouteException extends \RuntimeException
{
    public function __construct(Route $route)
    {
        $uri = Arr::first($route->methods()).' /'.ltrim($route->uri(), '/');

        parent::__construct("The current route ($uri) is not named");
    }
}
