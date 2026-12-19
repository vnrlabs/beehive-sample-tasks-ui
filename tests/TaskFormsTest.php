<?php

declare(strict_types=1);

use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Foundation\Application;
use PHPUnit\Framework\TestCase;
use VnrLabs\Beehive\SampleTasks\Task;
use VnrLabs\Beehive\SampleTasks\TaskPermissions;
use VnrLabs\Beehive\SampleTasks\TaskStatus;
use VnrLabs\Beehive\UserManagement\UserPermissions;

require_once __DIR__.'/TaskUiHost.php';

final class TaskFormsTest extends TestCase
{
    public function test_create_form_allows_create_only_actor_and_saves_authorized_initial_assignee(): void
    {
        TaskUiHost::run(function (Application $app): void {
            $owner = TaskUiHost::account('Creator');
            $other = TaskUiHost::account('Assignee');
            TaskUiHost::act($app, $owner, TaskPermissions::CREATE);
            $create = TaskUiHost::request($app, '/tasks/create');
            self::assertSame(200, $create->getStatusCode(), $create->getContent());
            self::assertStringContainsString('Assign to me', $create->getContent());
            self::assertStringContainsString('name="_token"', $create->getContent());
            self::assertSame(419, TaskUiHost::request($app, '/tasks', 'POST', ['title' => 'Task'])->getStatusCode());
            $app->instance('env', 'testing');
            $submit = static fn (array $attributes) => TaskUiHost::request($app, '/tasks', 'POST', $attributes);
            self::assertSame(302, $submit(['title' => 'Task', 'owner_id' => $other->id])->getStatusCode());
            self::assertSame(403, $submit(['title' => 'Denied', 'assignee_id' => (string) $other->id])->getStatusCode());
            self::assertSame(0, Task::query()->count());
            $saved = $submit(['title' => 'Creator only']);
            self::assertSame(200, $saved->getStatusCode(), $saved->getContent());
            self::assertStringContainsString('Task created.', $saved->getContent());
            self::assertStringNotContainsString('Creator only', $saved->getContent());
            self::assertSame($owner->id, Task::query()->firstOrFail()->assignee_id);

            foreach ([TaskPermissions::ASSIGN, UserPermissions::USER_READ] as $ability) {
                $app->make(Gate::class)->define($ability, static fn (): bool => true);
            }
            self::assertSame(200, $submit(['title' => 'Assigned task', 'assignee_id' => (string) $other->id])->getStatusCode());
            $task = Task::query()->where('title', 'Assigned task')->sole();
            self::assertSame($owner->id, $task->owner_id);
            self::assertSame($other->id, $task->assignee_id);
            self::assertSame(TaskStatus::Open, $task->status);
        });
    }

    public function test_edit_form_checks_read_and_update_and_preserves_partial_fields(): void
    {
        TaskUiHost::run(function (Application $app): void {
            $owner = TaskUiHost::account('Owner');
            TaskUiHost::act($app, $owner, TaskPermissions::READ, TaskPermissions::UPDATE);
            $task = TaskUiHost::task($owner, ['description' => 'Original description', 'due_date' => '2026-12-18']);
            $path = '/tasks/'.$task->id;
            $form = TaskUiHost::request($app, $path.'/edit');
            self::assertSame(200, $form->getStatusCode(), $form->getContent());
            self::assertStringContainsString('Original description', $form->getContent());
            self::assertStringContainsString('name="_method" value="PATCH"', $form->getContent());
            self::assertStringNotContainsString('name="assignee_id"', $form->getContent());
            $app->instance('env', 'testing');
            $patch = static fn (array $input) => TaskUiHost::request($app, $path, 'PATCH', $input);
            self::assertSame(302, $patch(['title' => 'Updated'])->getStatusCode());
            self::assertSame('Original description', $task->refresh()->description);
            self::assertSame('2026-12-18', $task->due_date->format('Y-m-d'));
            self::assertSame(302, $patch(['description' => '', 'due_date' => ''])->getStatusCode());
            self::assertNull($task->refresh()->description);
            self::assertNull($task->due_date);
            self::assertSame(302, $patch(['status' => 'completed'])->getStatusCode());
            self::assertSame(TaskStatus::Open, $task->refresh()->status);
            $task->forceFill(['status' => TaskStatus::Completed])->save();
            self::assertSame(403, TaskUiHost::request($app, $path.'/edit')->getStatusCode());
            self::assertSame(302, $patch(['title' => 'Closed change'])->getStatusCode());
            self::assertSame('Updated', $task->refresh()->title);
            $app->make(Gate::class)->define(TaskPermissions::READ, static fn (): bool => false);
            self::assertSame(403, TaskUiHost::request($app, $path.'/edit')->getStatusCode());
        });
    }
}
