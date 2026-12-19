<?php

declare(strict_types=1);

use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Foundation\Application;
use PHPUnit\Framework\TestCase;
use VnrLabs\Beehive\PlatformHookContracts\FilterHook;
use VnrLabs\Beehive\PlatformHookContracts\HookArguments;
use VnrLabs\Beehive\PlatformHookContracts\HookContext;
use VnrLabs\Beehive\PlatformHookContracts\HookDispatcher;
use VnrLabs\Beehive\SampleTasks\TaskPermissions;
use VnrLabs\Beehive\SampleTasks\TaskStatus;
use VnrLabs\Beehive\UiShell\Navigation\NavigationMenu;
use VnrLabs\Beehive\UiShell\UiSlot;

require_once __DIR__.'/TaskUiHost.php';

final class TaskDashboardTest extends TestCase
{
    public function test_workspace_navigation_and_dashboard_share_authorized_task_counts(): void
    {
        TaskUiHost::run(function (Application $app): void {
            $actor = TaskUiHost::account('Owner');
            $other = TaskUiHost::account('Other');
            TaskUiHost::act($app, $actor, TaskPermissions::READ);
            TaskUiHost::task($actor, ['due_date' => '2020-01-01']);
            TaskUiHost::task($actor, ['status' => TaskStatus::Completed, 'due_date' => '2020-01-01']);
            TaskUiHost::task($other, ['due_date' => '2020-01-01']);
            config(['ui-shell.admin.enabled' => true]);
            $menu = $app->make(NavigationMenu::class);
            $sections = $menu->sections('admin');
            self::assertSame('sample-tasks-ui.tasks', $sections['workspace'][0]['item']->key);
            self::assertNull($sections['workspace'][0]['item']->parent);

            $app->instance(HookDispatcher::class, new class($app) implements HookDispatcher
            {
                public function __construct(private readonly Application $app) {}

                public function doAction(string $name, ?HookArguments $arguments = null, ?HookContext $context = null): void {}

                public function applyFilters(string $name, mixed $value, ?HookArguments $arguments = null, ?HookContext $context = null): mixed
                {
                    foreach ($this->app->tagged('hook.filter:'.$name) as $handler) {
                        assert($handler instanceof FilterHook);
                        $value = $handler->handle($value, $context, $arguments);
                    }

                    return $value;
                }
            });
            $slot = $app->make(UiSlot::class);
            $result = $slot->sections('ui-shell.admin.dashboard.sections');
            self::assertCount(1, $result);
            $summary = $result[0]->data['summary'];
            self::assertSame([2, 1, 0, 1, 0, 1], array_values(get_object_vars($summary)));
            $html = view($result[0]->view, $result[0]->data)->render();
            self::assertStringContainsString('status%5B0%5D=completed', $html);
            self::assertStringContainsString('quick=overdue', $html);
            self::assertStringContainsString('aria-label="Overdue (1)"', $html);

            config(['sample-tasks-ui.dashboard.enabled' => false, 'sample-tasks-ui.navigation.enabled' => false]);
            self::assertSame([], $slot->sections('ui-shell.admin.dashboard.sections'));
            self::assertArrayNotHasKey('workspace', $menu->sections('admin'));
            config(['sample-tasks-ui.dashboard.enabled' => true, 'sample-tasks-ui.navigation.enabled' => true]);
            $app->make(Gate::class)->define(TaskPermissions::READ, static fn (): bool => false);
            $db = $app['db']->connection();
            $db->enableQueryLog();
            self::assertSame([], $slot->sections('ui-shell.admin.dashboard.sections'));
            self::assertArrayNotHasKey('workspace', $menu->sections('admin'));
            self::assertSame([], $db->getQueryLog());
        });
    }
}
