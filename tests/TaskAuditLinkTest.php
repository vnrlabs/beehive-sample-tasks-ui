<?php

declare(strict_types=1);

use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Foundation\Application;
use PHPUnit\Framework\TestCase;
use VnrLabs\Beehive\PlatformHookContracts\HookArguments;
use VnrLabs\Beehive\PlatformHookContracts\HookContext;
use VnrLabs\Beehive\PlatformHookContracts\HookDispatcher;
use VnrLabs\Beehive\SampleTasks\TaskPermissions;
use VnrLabs\Beehive\UiShell\UiSection;

require_once __DIR__.'/TaskUiHost.php';

final class TaskAuditLinkTest extends TestCase
{
    public function test_optional_host_history_link_uses_authorized_task_and_explicit_publisher_scope(): void
    {
        TaskUiHost::run(function (Application $app): void {
            $actor = TaskUiHost::account('Owner');
            $other = TaskUiHost::account('Other');
            $task = TaskUiHost::task($actor);
            $foreign = TaskUiHost::task($other);
            TaskUiHost::act($app, $actor, TaskPermissions::READ);
            $path = '/tasks/'.$task->id;
            self::assertStringNotContainsString('Fixture audit history', TaskUiHost::request($app, $path)->getContent());
            $app['view']->addNamespace('task-ui-fixture', __DIR__.'/Fixtures');
            $gate = $app->make(Gate::class);
            $app['router']->get('/fixture/history', static function () use ($gate) {
                $gate->authorize('fixture.audit.read');

                return response('Fixture history');
            })->middleware(['web', 'auth'])->name('fixture.history');
            $app['router']->getRoutes()->refreshNameLookups();
            $fixture = new class($gate) implements HookDispatcher
            {
                public array $allowedIds = [];

                public function __construct(private readonly Gate $gate) {}

                public function doAction(string $name, ?HookArguments $arguments = null, ?HookContext $context = null): void {}

                public function applyFilters(string $name, mixed $value, ?HookArguments $arguments = null, ?HookContext $context = null): mixed
                {
                    if ($name !== 'sample-tasks-ui.task.details.actions' || ! $this->gate->allows('fixture.audit.read')) {
                        return $value;
                    }
                    $this->allowedIds[] = $arguments->get('taskId');

                    return [...$value, new UiSection('task-ui-fixture::audit-link', [
                        'filters' => ['package_name' => 'vnrlabs/sample-tasks', 'subject_type' => 'task', 'subject_id' => $arguments->get('taskId')],
                    ], 'fixture.audit.read')];
                }
            };
            $app->instance(HookDispatcher::class, $fixture);
            self::assertStringNotContainsString('Fixture audit history', TaskUiHost::request($app, $path)->getContent());
            $gate->define('fixture.audit.read', static fn (): bool => true);
            $html = TaskUiHost::request($app, $path)->getContent();
            self::assertStringContainsString('Fixture audit history', $html);
            self::assertStringContainsString('package_name=vnrlabs%2Fsample-tasks', $html);
            self::assertStringContainsString('subject_type=task', $html);
            self::assertStringContainsString('subject_id='.$task->id, $html);
            self::assertSame(404, TaskUiHost::request($app, '/tasks/'.$foreign->id)->getStatusCode());
            self::assertSame([(string) $task->id], $fixture->allowedIds);
            $gate->define('fixture.audit.read', static fn (): bool => false);
            self::assertSame(403, TaskUiHost::request($app, '/fixture/history')->getStatusCode());
        });
    }
}
