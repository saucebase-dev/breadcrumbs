<?php

namespace Saucebase\Breadcrumbs\Tests;

use Orchestra\Testbench\TestCase;
use Saucebase\Breadcrumbs\Breadcrumbs;
use Saucebase\Breadcrumbs\BreadcrumbsServiceProvider;
use Saucebase\Breadcrumbs\Exceptions\DuplicateBreadcrumbException;
use Saucebase\Breadcrumbs\Exceptions\InvalidBreadcrumbException;
use Saucebase\Breadcrumbs\Generator;
use Saucebase\Breadcrumbs\Manager;

class BreadcrumbsTest extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return [BreadcrumbsServiceProvider::class];
    }

    protected function getPackageAliases($app): array
    {
        return ['Breadcrumbs' => Breadcrumbs::class];
    }

    protected function setUp(): void
    {
        parent::setUp();

        // Silence all exceptions by default so tests can register freely
        config([
            'breadcrumbs.files' => false,
            'breadcrumbs.unnamed-route-exception' => false,
            'breadcrumbs.missing-route-bound-breadcrumb-exception' => false,
            'breadcrumbs.invalid-named-breadcrumb-exception' => false,
        ]);
    }

    // -------------------------------------------------------------------------
    // for() — registration
    // -------------------------------------------------------------------------

    public function test_registers_a_breadcrumb(): void
    {
        Breadcrumbs::for('home', function (Generator $trail) {
            $trail->push('Home', 'http://example.com');
        });

        $this->assertTrue(Breadcrumbs::exists('home'));
    }

    public function test_throws_on_duplicate_name(): void
    {
        $this->expectException(DuplicateBreadcrumbException::class);

        Breadcrumbs::for('home', fn (Generator $trail) => $trail->push('Home', '/'));
        Breadcrumbs::for('home', fn (Generator $trail) => $trail->push('Home', '/'));
    }

    // -------------------------------------------------------------------------
    // exists()
    // -------------------------------------------------------------------------

    public function test_exists_returns_false_for_unregistered_name(): void
    {
        $this->assertFalse(Breadcrumbs::exists('does-not-exist'));
    }

    public function test_exists_returns_true_after_registration(): void
    {
        Breadcrumbs::for('page', fn (Generator $trail) => $trail->push('Page', '/page'));

        $this->assertTrue(Breadcrumbs::exists('page'));
    }

    // -------------------------------------------------------------------------
    // generate() — basic output
    // -------------------------------------------------------------------------

    public function test_generate_returns_collection(): void
    {
        Breadcrumbs::for('home', fn (Generator $trail) => $trail->push('Home', '/'));

        $crumbs = Breadcrumbs::generate('home');

        $this->assertCount(1, $crumbs);
        $this->assertSame('Home', $crumbs->first()->title);
        $this->assertSame('/', $crumbs->first()->url);
    }

    public function test_generate_multiple_crumbs(): void
    {
        Breadcrumbs::for('home', fn (Generator $trail) => $trail->push('Home', '/'));
        Breadcrumbs::for('about', function (Generator $trail) {
            $trail->parent('home');
            $trail->push('About', '/about');
        });

        $crumbs = Breadcrumbs::generate('about');

        $this->assertCount(2, $crumbs);
        $this->assertSame('Home', $crumbs->first()->title);
        $this->assertSame('About', $crumbs->last()->title);
    }

    public function test_generate_passes_params_to_callback(): void
    {
        Breadcrumbs::for('user', function (Generator $trail, string $name) {
            $trail->push($name, '/user/'.$name);
        });

        $crumbs = Breadcrumbs::generate('user', 'Alice');

        $this->assertSame('Alice', $crumbs->first()->title);
        $this->assertSame('/user/Alice', $crumbs->first()->url);
    }

    public function test_generate_returns_empty_collection_for_unregistered_name_when_exception_disabled(): void
    {
        config(['breadcrumbs.invalid-named-breadcrumb-exception' => false]);

        $crumbs = Breadcrumbs::generate('missing');

        $this->assertCount(0, $crumbs);
    }

    public function test_generate_throws_for_unregistered_name_when_exception_enabled(): void
    {
        config(['breadcrumbs.invalid-named-breadcrumb-exception' => true]);

        $this->expectException(InvalidBreadcrumbException::class);

        Breadcrumbs::generate('missing');
    }

    // -------------------------------------------------------------------------
    // push() — extra data
    // -------------------------------------------------------------------------

    public function test_push_stores_extra_data(): void
    {
        Breadcrumbs::for('home', function (Generator $trail) {
            $trail->push('Home', '/', ['icon' => 'house']);
        });

        $crumbs = Breadcrumbs::generate('home');

        $this->assertSame('house', $crumbs->first()->icon);
    }

    public function test_push_allows_null_url(): void
    {
        Breadcrumbs::for('home', fn (Generator $trail) => $trail->push('Home'));

        $crumbs = Breadcrumbs::generate('home');

        $this->assertNull($crumbs->first()->url);
    }

    // -------------------------------------------------------------------------
    // parent()
    // -------------------------------------------------------------------------

    public function test_parent_prepends_ancestor_crumbs(): void
    {
        Breadcrumbs::for('home', fn (Generator $trail) => $trail->push('Home', '/'));
        Breadcrumbs::for('blog', function (Generator $trail) {
            $trail->parent('home');
            $trail->push('Blog', '/blog');
        });
        Breadcrumbs::for('post', function (Generator $trail, string $slug) {
            $trail->parent('blog');
            $trail->push($slug, '/blog/'.$slug);
        });

        $crumbs = Breadcrumbs::generate('post', 'hello-world');

        $this->assertCount(3, $crumbs);
        $this->assertSame('Home', $crumbs->get(0)->title);
        $this->assertSame('Blog', $crumbs->get(1)->title);
        $this->assertSame('hello-world', $crumbs->get(2)->title);
    }

    public function test_parent_throws_when_ancestor_not_registered(): void
    {
        config(['breadcrumbs.invalid-named-breadcrumb-exception' => true]);

        Breadcrumbs::for('child', function (Generator $trail) {
            $trail->parent('nonexistent');
            $trail->push('Child', '/child');
        });

        $this->expectException(InvalidBreadcrumbException::class);

        Breadcrumbs::generate('child');
    }

    // -------------------------------------------------------------------------
    // before() / after() hooks
    // -------------------------------------------------------------------------

    public function test_before_callback_prepends_crumb(): void
    {
        Breadcrumbs::before(fn (Generator $trail) => $trail->push('Always First', '/'));
        Breadcrumbs::for('page', fn (Generator $trail) => $trail->push('Page', '/page'));

        $crumbs = Breadcrumbs::generate('page');

        $this->assertCount(2, $crumbs);
        $this->assertSame('Always First', $crumbs->first()->title);
        $this->assertSame('Page', $crumbs->last()->title);
    }

    public function test_after_callback_appends_crumb(): void
    {
        Breadcrumbs::after(fn (Generator $trail) => $trail->push('Always Last', '/last'));
        Breadcrumbs::for('page', fn (Generator $trail) => $trail->push('Page', '/page'));

        $crumbs = Breadcrumbs::generate('page');

        $this->assertCount(2, $crumbs);
        $this->assertSame('Page', $crumbs->first()->title);
        $this->assertSame('Always Last', $crumbs->last()->title);
    }

    // -------------------------------------------------------------------------
    // setCurrentRoute() / clearCurrentRoute()
    // -------------------------------------------------------------------------

    public function test_set_current_route_used_by_generate(): void
    {
        Breadcrumbs::for('dashboard', fn (Generator $trail) => $trail->push('Dashboard', '/dashboard'));

        Breadcrumbs::setCurrentRoute('dashboard');
        $crumbs = Breadcrumbs::generate();

        $this->assertCount(1, $crumbs);
        $this->assertSame('Dashboard', $crumbs->first()->title);
    }

    public function test_clear_current_route_removes_override(): void
    {
        Breadcrumbs::for('dashboard', fn (Generator $trail) => $trail->push('Dashboard', '/dashboard'));

        Breadcrumbs::setCurrentRoute('dashboard');
        Breadcrumbs::clearCurrentRoute();

        // After clearing, generate() falls back to the real route (none in test context)
        // which returns an empty collection when exceptions are disabled
        $crumbs = Breadcrumbs::generate();

        $this->assertCount(0, $crumbs);
    }

    public function test_set_current_route_passes_params(): void
    {
        Breadcrumbs::for('user', function (Generator $trail, string $name) {
            $trail->push($name, '/user/'.$name);
        });

        Breadcrumbs::setCurrentRoute('user', 'Bob');
        $crumbs = Breadcrumbs::generate();

        $this->assertSame('Bob', $crumbs->first()->title);
    }

    // -------------------------------------------------------------------------
    // Manager is a singleton
    // -------------------------------------------------------------------------

    public function test_manager_is_a_singleton(): void
    {
        $a = $this->app->make(Manager::class);
        $b = $this->app->make(Manager::class);

        $this->assertSame($a, $b);
    }

    // -------------------------------------------------------------------------
    // registerBreadcrumbs() — double-boot guard
    // -------------------------------------------------------------------------

    public function test_register_breadcrumbs_called_twice_does_not_throw(): void
    {
        // Simulates DeferrableProvider double-boot: the service provider's boot()
        // is triggered a second time when a deferred provider is resolved mid-boot.
        // The once-per-app guard (the breadcrumbs.files-loaded binding) must prevent re-execution.
        $provider = new BreadcrumbsServiceProvider($this->app);

        $file = tempnam(sys_get_temp_dir(), 'breadcrumbs_test_').'.php';
        file_put_contents($file, '<?php Breadcrumbs::for("double-boot-test", fn($t) => $t->push("Test", "/"));');

        try {
            config(['breadcrumbs.files' => $file]);

            $provider->registerBreadcrumbs();
            $provider->registerBreadcrumbs(); // second call must be a no-op

            $this->assertTrue(Breadcrumbs::exists('double-boot-test'));
        } finally {
            unlink($file);
        }
    }

    public function test_register_breadcrumbs_loads_files_once_across_provider_instances(): void
    {
        // A DeferrableProvider can be instantiated a second time for the same app
        // mid-boot; the files must still load only once (else DuplicateBreadcrumbException).
        $file = tempnam(sys_get_temp_dir(), 'breadcrumbs_test_').'.php';
        file_put_contents($file, '<?php Breadcrumbs::for("two-instances-test", fn($t) => $t->push("Test", "/"));');

        try {
            config(['breadcrumbs.files' => $file]);

            (new BreadcrumbsServiceProvider($this->app))->registerBreadcrumbs();
            (new BreadcrumbsServiceProvider($this->app))->registerBreadcrumbs();

            $this->assertTrue(Breadcrumbs::exists('two-instances-test'));
        } finally {
            unlink($file);
        }
    }

    public function test_register_breadcrumbs_loads_files_again_for_a_new_app(): void
    {
        // Each test boots a new app in the same PHP process; the new app's
        // Manager must get the trails again.
        $file = tempnam(sys_get_temp_dir(), 'breadcrumbs_test_').'.php';
        file_put_contents($file, '<?php Breadcrumbs::for("new-app-test", fn($t) => $t->push("Test", "/"));');

        try {
            config(['breadcrumbs.files' => $file]);
            (new BreadcrumbsServiceProvider($this->app))->registerBreadcrumbs();

            $this->refreshApplication();
            config(['breadcrumbs.files' => $file]);
            (new BreadcrumbsServiceProvider($this->app))->registerBreadcrumbs();

            $this->assertTrue(Breadcrumbs::exists('new-app-test'));
        } finally {
            unlink($file);
        }
    }
}
