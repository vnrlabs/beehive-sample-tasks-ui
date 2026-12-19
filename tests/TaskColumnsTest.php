<?php

declare(strict_types=1);

use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Application;
use PHPUnit\Framework\TestCase;
use VnrLabs\Beehive\PlatformHookContracts\HookArguments;
use VnrLabs\Beehive\PlatformHookContracts\HookContext;
use VnrLabs\Beehive\PlatformHookContracts\HookDispatcher;
use VnrLabs\Beehive\SampleTasks\TaskListQuery;
use VnrLabs\Beehive\SampleTasks\TaskPermissions;
use VnrLabs\Beehive\SampleTasksUi\TaskListingColumn;
use VnrLabs\Beehive\UiShell\UiSection;

require_once __DIR__.'/TaskUiHost.php';

final class TaskColumnsTest extends TestCase
{
    public function test_listing_columns_integrate_protected_queries_and_batched_display_values(): void
    {
        TaskUiHost::run(function (Application $app): void {
            $owner = TaskUiHost::account('Owner');
            $other = TaskUiHost::account('Other');
            TaskUiHost::act($app, $owner, TaskPermissions::READ, 'fixture.estimate.read');
            $app['view']->addNamespace('task-ui-fixture', __DIR__.'/Fixtures');
            $app['translator']->addLines([
                'columns.points' => 'Fixture points',
                'columns.note' => 'Fixture note',
            ], 'en', 'task-ui-fixture');
            $db = $app['db']->connection();
            $db->getSchemaBuilder()->create('fixture_list_points', static function (Blueprint $table): void {
                $table->foreignId('task_id')->primary();
                $table->integer('points');
            });
            foreach (range(1, 27) as $n) {
                $task = TaskUiHost::task($owner, ['title' => 'Task number '.$n]);
                $db->table('fixture_list_points')->insert(['task_id' => $task->id, 'points' => $n]);
            }
            $foreign = TaskUiHost::task($other, ['title' => 'FOREIGN TASK']);
            $db->table('fixture_list_points')->insert(['task_id' => $foreign->id, 'points' => 900]);
            $fixture = new class($app) implements HookDispatcher
            {
                public array $batches = [];

                public bool $invalid = false;

                public function __construct(private readonly Application $app) {}

                public function doAction(string $name, ?HookArguments $arguments = null, ?HookContext $context = null): void {}

                public function applyFilters(string $name, mixed $value, ?HookArguments $arguments = null, ?HookContext $context = null): mixed
                {
                    $allowed = $this->app->make(Gate::class)->allows('fixture.estimate.read');
                    if (! $allowed) {
                        return $value;
                    }
                    if ($name === TaskListQuery::HOOK) {
                        $value->query->leftJoin('fixture_list_points', 'fixture_list_points.task_id', '=', 'sample_tasks.id')
                            ->addSelect('fixture_list_points.points as task_extension_fixture_points');
                        $value->project('fixture.estimate', ['points' => 'task_extension_fixture_points']);
                        $minimum = $arguments->get('extensions')['fixture.estimate']['minimum'] ?? null;
                        if ($minimum !== null) {
                            $value->query->where('fixture_list_points.points', '>=', (int) $minimum);
                            $value->acknowledgeFilters('fixture.estimate');
                        }
                        if ($arguments->get('sort') === 'fixture.estimate.points') {
                            $value->query->orderBy('fixture_list_points.points', $arguments->get('direction'));
                            $value->acknowledgeSort('fixture.estimate.points');
                        }
                    }
                    if ($name === 'sample-tasks-ui.task.list.filters') {
                        return [new UiSection('task-ui-fixture::list-filters', [
                            'minimum' => $arguments->get('extensions')['fixture.estimate']['minimum'] ?? '',
                        ], 'fixture.estimate.read')];
                    }
                    if ($name === 'sample-tasks-ui.task.list.columns') {
                        $ids = $arguments->get('taskIds');
                        $this->batches[] = $ids;
                        $points = new TaskListingColumn('fixture.estimate.points', 'task-ui-fixture::columns.points',
                            'task-ui-fixture::list-cell', 'fixture.estimate.read', namespace: 'fixture.estimate', field: 'points', sortable: true);
                        $notes = new TaskListingColumn('fixture.notes.label', 'task-ui-fixture::columns.note', 'task-ui-fixture::list-cell',
                            values: [$ids[0] => '<img src=x onerror=alert(1)>']);

                        return $this->invalid ? [$points, $points] : [$points, $notes];
                    }

                    return $value;
                }
            };
            $app->instance(HookDispatcher::class, $fixture);
            $url = '/tasks?'.http_build_query(['extensions' => ['fixture.estimate' => ['minimum' => 2]], 'sort' => 'fixture.estimate.points', 'direction' => 'asc']);
            $page = TaskUiHost::request($app, $url);
            $html = $page->getContent();
            self::assertSame(200, $page->getStatusCode(), $html);
            self::assertStringContainsString('Minimum points', $html);
            self::assertStringContainsString('Fixture points', $html);
            self::assertStringContainsString('Fixture note', $html);
            self::assertStringContainsString('fixture.estimate.points', $html);
            self::assertStringContainsString('extensions%5Bfixture.estimate%5D%5Bminimum%5D=2', $html);
            self::assertStringContainsString('&lt;img', $html);
            self::assertStringNotContainsString('<img src=x', $html);
            self::assertStringNotContainsString('FOREIGN TASK', $html);
            self::assertCount(25, $fixture->batches[0]);
            self::assertSame('2', $fixture->batches[0][0]);
            self::assertStringContainsString('Task number 27', TaskUiHost::request($app, $url.'&page=2')->getContent());
            self::assertSame(['27'], $fixture->batches[1]);

            $fixture->invalid = true;
            self::assertSame(422, TaskUiHost::request($app, $url)->getStatusCode());
            $app->make(Gate::class)->define('fixture.estimate.read', static fn (): bool => false);
            self::assertSame(422, TaskUiHost::request($app, $url)->getStatusCode());
            self::assertStringNotContainsString('Minimum points', TaskUiHost::request($app, '/tasks')->getContent());
            unset($app[HookDispatcher::class]);
            self::assertSame(200, TaskUiHost::request($app, '/tasks')->getStatusCode());
            self::assertSame(422, TaskUiHost::request($app, $url)->getStatusCode());
        });
    }
}
