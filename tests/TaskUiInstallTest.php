<?php

declare(strict_types=1);

use Composer\InstalledVersions;
use Illuminate\Auth\GenericUser;
use Illuminate\Contracts\Console\Kernel as ConsoleKernel;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\BootProviders;
use Illuminate\Http\Request;
use PHPUnit\Framework\TestCase;
use VnrLabs\Beehive\SampleTasksUi\SampleTasksUiServiceProvider;

final class TaskUiInstallTest extends TestCase
{
    public function test_clean_host_routes_and_middleware_with_default_and_alternate_prefix(): void
    {
        foreach (['tasks', 'workspace/work'] as $prefix) {
            $app = Application::configure(getcwd())->withRouting()->withMiddleware()->withExceptions()->create();
            $app->beforeBootstrapping(BootProviders::class, static function (Application $app) use ($prefix): void {
                $app['config']->set([
                    'sample-tasks-ui.route_prefix' => $prefix,
                    'sample-tasks-ui.middleware' => ['throttle:60,1'],
                    'cache.default' => 'array',
                    'session.driver' => 'array',
                    'app.key' => 'base64:'.base64_encode(str_repeat('s', 32)),
                ]);
            });
            try {
                $app->make(ConsoleKernel::class)->bootstrap();
                self::assertCount(1, $app->getProviders(SampleTasksUiServiceProvider::class));
                foreach (['sample-tasks-api', 'identity-ui', 'platform-audit-ui', 'platform-hooks-laravel', 'access-control-ui'] as $optional) {
                    self::assertFalse(InstalledVersions::isInstalled('vnrlabs/'.$optional));
                }
                self::assertSame([25, 50, 100], config('sample-tasks-ui.listing.page_sizes'));
                self::assertTrue(config('sample-tasks-ui.listing.columns.owner'));
                self::assertFalse(config('sample-tasks-ui.listing.columns.description'));
                self::assertTrue(config('sample-tasks-ui.navigation.enabled'));
                self::assertTrue(config('sample-tasks-ui.dashboard.enabled'));
                foreach (config('sample-tasks-ui.views') as $view) {
                    self::assertTrue(view()->exists($view));
                }
                self::assertSame('Tasks', __('sample-tasks-ui::tasks.tasks'));
                self::assertStringContainsString('data-ui-shell-area="admin"', view('sample-tasks-ui::tasks.feedback', ['message' => 'Fixture'])->render());

                $routes = $app['router']->getRoutes();
                foreach (['index' => ['GET', 'HEAD'], 'create' => ['GET', 'HEAD'], 'store' => ['POST'],
                    'user-options' => ['GET', 'HEAD'], 'show' => ['GET', 'HEAD'], 'edit' => ['GET', 'HEAD'],
                    'update' => ['PATCH'], 'assignment' => ['PATCH'], 'status' => ['PATCH'], 'destroy' => ['DELETE']] as $name => $methods) {
                    $route = $routes->getByName('sample-tasks-ui.tasks.'.$name);
                    self::assertSame($methods, $route->methods());
                    self::assertSame(['web', 'auth', 'throttle:60,1'], $route->gatherMiddleware());
                }
                self::assertSame('sample-tasks-ui.tasks.create', $routes->match(Request::create('/'.$prefix.'/create'))->getName());
                self::assertSame('sample-tasks-ui.tasks.user-options', $routes->match(Request::create('/'.$prefix.'/user-options'))->getName());
                $kernel = $app->make(Kernel::class);
                self::assertSame(401, $kernel->handle(Request::create('/'.$prefix, server: ['HTTP_ACCEPT' => 'application/json']))->getStatusCode());
                $app['auth']->guard()->setUser(new GenericUser(['id' => 1]));
                self::assertSame(419, $kernel->handle(Request::create('/'.$prefix, 'POST'))->getStatusCode());
            } finally {
                restore_exception_handler();
                restore_error_handler();
            }
        }
    }
}
