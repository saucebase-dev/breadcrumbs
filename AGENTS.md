# saucebase/breadcrumbs

Breadcrumb trails for Laravel apps, used by `saucebase/core`. `.ai/guidelines/` is the guideline for apps that use the package; this file is for changing the package.

## Loading trail files

`BreadcrumbsServiceProvider::registerBreadcrumbs()` loads the trail files **once per app**, guarded by the `breadcrumbs.files-loaded` binding in the container. Keep both halves:

- The provider is deferred, so Laravel can create a second provider instance for the same app mid-boot. A guard on the provider instance (a property) misses that, and the second load throws `DuplicateBreadcrumbException`.
- A new app in the same PHP process (each test, Octane-style reboots) must load the files again. `require_once` misses that: the second app gets no trails.

So: no per-instance flag, no `require_once`. The tests `test_register_breadcrumbs_loads_files_once_across_provider_instances` and `test_register_breadcrumbs_loads_files_again_for_a_new_app` cover each half.

## Route parameters

There are two paths, and both stay as they are:

- `Breadcrumbs::current()` / `render()` (`Manager::getCurrentRoute()`) pass the current route's parameters **in route order**.
- `Breadcrumbs::generate($name, ...$params)` passes what the caller gives it. Saucebase core spreads `request()->route()->parameters()`, a string-keyed array, so those reach the callback **by name**: a callback's parameter names must match the route's (the Saucebase docs document this).

Don't make `generate()` positional: apps rely on name matching, and positional values would silently swap when a callback lists them in another order.

## Tests

```bash
vendor/bin/phpunit
```
