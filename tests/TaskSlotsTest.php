<?php

declare(strict_types=1);

use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Application;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\TestCase;
use VnrLabs\Beehive\PlatformHookContracts\HookArguments;
use VnrLabs\Beehive\PlatformHookContracts\HookContext;
use VnrLabs\Beehive\PlatformHookContracts\HookDispatcher;
use VnrLabs\Beehive\SampleTasks\Task;
use VnrLabs\Beehive\SampleTasks\TaskPermissions;
use VnrLabs\Beehive\UiShell\UiSection;

require_once __DIR__.'/TaskUiHost.php';

final class TaskSlotsTest extends TestCase
{
    public function test_form_and_details_slots_are_authorized_and_preserve_atomic_extension_saves(): void
    {
        TaskUiHost::run(function (Application $app): void {
            $actor = TaskUiHost::account('Owner');
            TaskUiHost::act($app, $actor, TaskPermissions::CREATE, TaskPermissions::READ, TaskPermissions::UPDATE, 'fixture.estimate.write');
            $app['view']->addNamespace('task-ui-fixture', __DIR__.'/Fixtures');
            $db = $app['db']->connection();
            $db->getSchemaBuilder()->create('fixture_estimates', static function (Blueprint $table): void {
                $table->foreignId('task_id')->primary();
                $table->integer('points');
            });
            $fixture = new class($app) implements HookDispatcher
            {
                public array $seen = [];

                public function __construct(private readonly Application $app) {}

                public function doAction(string $name, ?HookArguments $arguments = null, ?HookContext $context = null): void {}

                public function applyFilters(string $name, mixed $value, ?HookArguments $arguments = null, ?HookContext $context = null): mixed
                {
                    $gate = $this->app->make(Gate::class);
                    if ($name === 'sample-tasks-ui.task.form.fields' && $gate->allows('fixture.estimate.write')) {
                        $this->seen[] = $arguments->all();

                        return [new UiSection('task-ui-fixture::fields', [
                            'operation' => $arguments->get('operation'),
                            'safeOldInput' => ['fixture.estimate' => ['points', 'secret_key']],
                        ], 'fixture.estimate.write')];
                    }
                    if ($name === 'sample-tasks-ui.task.details.actions' && $gate->allows('fixture.estimate.write')) {
                        return [new UiSection('task-ui-fixture::details', ['taskId' => $arguments->get('taskId')], 'fixture.estimate.write')];
                    }
                    if ($name === 'sample-tasks.extensions.persist') {
                        $gate->authorize('fixture.estimate.write');
                        $data = $arguments->get('extensions')['fixture.estimate'] ?? null;
                        if ($data === null) {
                            return $value;
                        }
                        $points = filter_var($data['points'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                        if ($points === false) {
                            throw ValidationException::withMessages(['extensions.fixture.estimate.points' => 'Enter positive points.']);
                        }
                        $this->app['db']->connection($arguments->get('connection'))->table('fixture_estimates')
                            ->updateOrInsert(['task_id' => $arguments->get('taskId')], ['points' => $points]);

                        return [...$value, 'fixture.estimate'];
                    }

                    return $value;
                }
            };
            $app->instance(HookDispatcher::class, $fixture);
            $create = TaskUiHost::request($app, '/tasks/create')->getContent();
            self::assertSame(1, substr_count($create, '<form'));
            self::assertStringContainsString('data-fixture-fields="create"', $create);
            self::assertSame(['operation' => 'create', 'taskId' => null], $fixture->seen[0]);
            $app->instance('env', 'testing');
            $create = static fn (array $extensions) => TaskUiHost::request($app, '/tasks', 'POST', ['title' => 'Combined', 'extensions' => $extensions]);
            self::assertSame(302, $create(['fixture.estimate' => ['points' => '-4'], 'unknown.namespace' => ['field' => 'PRIVATE']])->getStatusCode());
            self::assertSame(0, Task::query()->count());
            $session = $app['session']->driver();
            self::assertSame(['fixture.estimate' => ['points' => '-4']], $session->getOldInput('extensions'));
            self::assertTrue($session->get('errors')->getBag('default')->has('extensions.fixture.estimate.points'));
            self::assertSame(302, $create(['fixture.estimate' => ['points' => '3']])->getStatusCode());
            $task = Task::query()->sole();
            self::assertSame(3, $db->table('fixture_estimates')->value('points'));

            $path = '/tasks/'.$task->id;
            self::assertSame(200, TaskUiHost::request($app, $path.'/edit')->getStatusCode());
            self::assertSame(['operation' => 'update', 'taskId' => (string) $task->id], $fixture->seen[array_key_last($fixture->seen)]);
            self::assertSame(302, TaskUiHost::request($app, $path, 'PATCH', ['extensions' => ['fixture.estimate' => ['points' => '5']]])->getStatusCode());
            self::assertSame(5, $db->table('fixture_estimates')->value('points'));
            self::assertSame('Combined', $task->refresh()->title);
            config(['sample-tasks-ui.views.show' => 'task-ui-fixture::show-child']);
            $html = TaskUiHost::request($app, $path.'?view=unauthorized')->getContent();
            self::assertStringContainsString('Host details action', $html);
            self::assertStringContainsString('data-fixture-independent', $html);
            self::assertStringNotContainsString('data-fixture-fields', $html);

            $app->make(Gate::class)->define('fixture.estimate.write', static fn (): bool => false);
            self::assertStringNotContainsString('data-fixture-independent', TaskUiHost::request($app, $path)->getContent());
            self::assertSame(403, $create(['fixture.estimate' => ['points' => '8']])->getStatusCode());
            self::assertSame(1, Task::query()->count());
        });
    }
}
