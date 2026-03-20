<?php

namespace Saucebase\Breadcrumbs;

use Illuminate\Routing\Router;
use Illuminate\Support\Collection;
use Illuminate\Support\Traits\Macroable;
use Saucebase\Breadcrumbs\Exceptions\DuplicateBreadcrumbException;
use Saucebase\Breadcrumbs\Exceptions\InvalidBreadcrumbException;
use Saucebase\Breadcrumbs\Exceptions\UnnamedRouteException;

/**
 * The main Breadcrumbs singleton class, responsible for registering and generating breadcrumbs.
 */
class Manager
{
    use Macroable;

    /** @var array The registered breadcrumb-generating callbacks. */
    protected array $callbacks = [];

    /** @var array Closures to call before generating breadcrumbs for the current page. */
    protected array $before = [];

    /** @var array Closures to call after generating breadcrumbs for the current page. */
    protected array $after = [];

    /** @var array|null The current route name and parameters. */
    protected ?array $route = null;

    public function __construct(
        protected Generator $generator,
        protected Router $router,
    ) {}

    /**
     * Register a breadcrumb-generating callback for a page.
     *
     * @throws DuplicateBreadcrumbException if the given name has already been used.
     */
    public function for(string $name, callable $callback): void
    {
        if (isset($this->callbacks[$name])) {
            throw new DuplicateBreadcrumbException($name);
        }

        $this->callbacks[$name] = $callback;
    }

    /**
     * Register a closure to call before generating breadcrumbs for the current page.
     *
     * For example, this can be used to always prepend the homepage without needing to manually add it to each page.
     */
    public function before(callable $callback): void
    {
        $this->before[] = $callback;
    }

    /**
     * Register a closure to call after generating breadcrumbs for the current page.
     */
    public function after(callable $callback): void
    {
        $this->after[] = $callback;
    }

    /**
     * Check if a breadcrumb with the given name exists.
     *
     * If no name is given, defaults to the current route name.
     */
    public function exists(?string $name = null): bool
    {
        if (is_null($name)) {
            try {
                [$name] = $this->getCurrentRoute();
            } catch (UnnamedRouteException $e) {
                return false;
            }
        }

        return isset($this->callbacks[$name]);
    }

    /**
     * Generate a set of breadcrumbs for a page.
     *
     * @param  string|null  $name  The name of the current page.
     * @param  mixed  ...$params  The parameters to pass to the closure for the current page.
     * @return Collection The generated breadcrumbs.
     *
     * @throws UnnamedRouteException if no name is given and the current route doesn't have an associated name.
     * @throws InvalidBreadcrumbException if the name is (or any ancestor names are) not registered.
     */
    public function generate(?string $name = null, mixed ...$params): Collection
    {
        $origName = $name;

        if ($name === null) {
            try {
                [$name, $params] = $this->getCurrentRoute();
            } catch (UnnamedRouteException $e) {
                if (config('breadcrumbs.unnamed-route-exception')) {
                    throw $e;
                }

                return new Collection;
            }
        }

        try {
            return $this->generator->generate($this->callbacks, $this->before, $this->after, $name, $params);
        } catch (InvalidBreadcrumbException $e) {
            if ($origName === null && config('breadcrumbs.missing-route-bound-breadcrumb-exception')) {
                $e->setIsRouteBound();
                throw $e;
            }

            if ($origName !== null && config('breadcrumbs.invalid-named-breadcrumb-exception')) {
                throw $e;
            }

            return new Collection;
        }
    }

    /**
     * Get the last breadcrumb for the current page.
     *
     * @throws UnnamedRouteException if the current route doesn't have an associated name.
     * @throws InvalidBreadcrumbException if the name is (or any ancestor names are) not registered.
     */
    public function current(): ?object
    {
        return $this->generate()->where('current', '!==', false)->last();
    }

    /**
     * Get the current route name and parameters.
     *
     * @return array A two-element array: [string $name, array $params]
     *
     * @throws UnnamedRouteException if the current route doesn't have an associated name.
     */
    protected function getCurrentRoute(): array
    {
        if ($this->route) {
            return $this->route;
        }

        $route = $this->router->current();

        if ($route === null) {
            return ['errors.404', []];
        }

        $name = $route->getName();

        if ($name === null) {
            throw new UnnamedRouteException($route);
        }

        $params = array_values(array_map(
            fn (string $parameterName) => $route->parameter($parameterName),
            $route->parameterNames()
        ));

        return [$name, $params];
    }

    /**
     * Set the current route name and parameters to use when calling generate() with no parameters.
     */
    public function setCurrentRoute(string $name, mixed ...$params): void
    {
        $this->route = [$name, $params];
    }

    /**
     * Clear the previously set route name and parameters.
     */
    public function clearCurrentRoute(): void
    {
        $this->route = null;
    }
}
