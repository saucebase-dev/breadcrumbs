# saucebase/breadcrumbs — AI Context

## Overview

`saucebase/breadcrumbs` is a minimal fork of `diglactic/laravel-breadcrumbs`. Blade rendering is removed. Breadcrumbs are consumed as JSON data via Inertia props — never rendered server-side via Blade.

## Facade API (`Breadcrumbs::`)

| Method | Signature | Description |
|--------|-----------|-------------|
| `for` | `for(string $name, callable $callback): void` | Register a breadcrumb definition |
| `before` | `before(callable $callback): void` | Callback run before every generation (e.g. prepend Home) |
| `after` | `after(callable $callback): void` | Callback run after every generation |
| `exists` | `exists(?string $name = null): bool` | Check if a named breadcrumb is registered |
| `generate` | `generate(?string $name = null, ...$params): Collection` | Generate breadcrumbs as a Collection of stdClass |
| `current` | `current(): ?object` | Get the last breadcrumb for the current route |
| `setCurrentRoute` | `setCurrentRoute(string $name, ...$params): void` | Override current route (useful in tests) |
| `clearCurrentRoute` | `clearCurrentRoute(): void` | Clear route override |

## Generator (Trail) API

The `Generator` instance (`$trail`) is passed as the first argument to every `Breadcrumbs::for` callback.

| Method | Description |
|--------|-------------|
| `push(string $title, ?string $url = null, array $data = [])` | Add a breadcrumb item |
| `parent(string $name, ...$params)` | Call another breadcrumb definition (for nesting) |

Each `push()` creates a `stdClass` with `title`, `url`, and any extra `$data` keys merged in.

## Config Keys

```php
'files' => base_path('routes/breadcrumbs.php'),   // File(s) to load
'unnamed-route-exception' => true,                  // UnnamedRouteException
'missing-route-bound-breadcrumb-exception' => true, // InvalidBreadcrumbException (route-bound)
'invalid-named-breadcrumb-exception' => true,       // InvalidBreadcrumbException (named)
```

## Exception Types

| Class | When thrown |
|-------|-------------|
| `DuplicateBreadcrumbException` | `Breadcrumbs::for()` called twice with same name |
| `InvalidBreadcrumbException` | `generate()` called for an unregistered name |
| `UnnamedRouteException` | Route-bound generation on a route with no name |

## Saucebase Integration Pattern

Breadcrumbs are shared as Inertia props — not rendered via Blade:

```php
// app/Http/Middleware/HandleInertiaRequests.php
if ($routeName && Breadcrumbs::exists($routeName)) {
    $breadcrumbs = Breadcrumbs::generate($routeName, ...request()->route()->parameters());

    return collect($breadcrumbs)->map(fn (\stdClass $crumb) => [
        'title' => 'breadcrumbs.'.$crumb->title,
        'url' => $crumb->url,
        'attributes' => $crumb->data ?? [],
    ])->toArray();
}
```

## Module Breadcrumbs Loading

`App\Providers\BreadcrumbServiceProvider` loads module breadcrumbs after the package loads the core file:

```php
// modules/Settings/routes/breadcrumbs.php
use Saucebase\Breadcrumbs\Breadcrumbs;
use Saucebase\Breadcrumbs\Generator as Trail;

Breadcrumbs::for('settings.index', function (Trail $trail) {
    $trail->parent('dashboard');
    $trail->push('settings.index', route('settings.index'));
});
```

## Code Snippets

### Simple crumb
```php
Breadcrumbs::for('dashboard', function (Trail $trail) {
    $trail->push('Dashboard', route('dashboard'));
});
```

### Crumb with parent
```php
Breadcrumbs::for('settings.index', function (Trail $trail) {
    $trail->parent('dashboard');
    $trail->push('Settings', route('settings.index'));
});
```

### Crumb with route parameters
```php
Breadcrumbs::for('users.show', function (Trail $trail, User $user) {
    $trail->parent('users.index');
    $trail->push($user->name, route('users.show', $user));
});
```
