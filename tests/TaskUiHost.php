<?php

declare(strict_types=1);

use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Contracts\Console\Kernel as ConsoleKernel;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use VnrLabs\Beehive\PlatformContracts\AuditEntry;
use VnrLabs\Beehive\PlatformContracts\AuditRecorder;
use VnrLabs\Beehive\SampleTasks\Task;
use VnrLabs\Beehive\UserManagement\LocalUser;

final class TaskUiHost
{
    public static function run(Closure $test): void
    {
        $app = Application::configure(getcwd())->withRouting()->withMiddleware()->withExceptions()->create();
        try {
            $app->make(ConsoleKernel::class)->bootstrap();
            config([
                'session.driver' => 'array', 'cache.default' => 'array', 'app.key' => 'base64:'.base64_encode(str_repeat('s', 32)),
                'logging.default' => 'stderr',
                'database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:',
            ]);
            (require \Composer\InstalledVersions::getInstallPath('vnrlabs/user-management').'/database/migrations/2026_12_12_000000_create_local_users.php')->up();
            (require \Composer\InstalledVersions::getInstallPath('vnrlabs/sample-tasks').'/database/migrations/2026_12_13_000001_create_sample_tasks.php')->up();
            $app->instance(AuditRecorder::class, new class implements AuditRecorder
            {
                public function record(AuditEntry $entry): void {}
            });
            $test($app);
        } finally {
            restore_exception_handler();
            restore_error_handler();
        }
    }

    public static function account(string $name, bool $active = true): LocalUser
    {
        $user = new LocalUser;
        $user->forceFill(['name' => $name, 'is_active' => $active])->saveOrFail();

        return $user;
    }

    public static function act(Application $app, LocalUser $user, string ...$grants): void
    {
        $app['auth']->guard()->setUser($user);
        foreach ($grants as $grant) {
            $app->make(Gate::class)->define($grant, static fn (): bool => true);
        }
    }

    public static function request(Application $app, string $path, string $method = 'GET', array $data = [], bool $json = false): Response
    {
        return $app->make(Kernel::class)->handle(Request::create($path, $method, $data,
            server: $json ? ['HTTP_ACCEPT' => 'application/json'] : []));
    }

    public static function task(LocalUser $owner, array $attributes = []): Task
    {
        $task = new Task;
        $task->forceFill($attributes + ['title' => 'Review plan', 'owner_id' => $owner->getKey()])->saveOrFail();

        return $task;
    }
}
