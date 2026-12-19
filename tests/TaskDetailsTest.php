<?php

declare(strict_types=1);

use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Foundation\Application;
use PHPUnit\Framework\TestCase;
use VnrLabs\Beehive\SampleTasks\TaskPermissions;
use VnrLabs\Beehive\SampleTasks\TaskStatus;
use VnrLabs\Beehive\UserManagement\UserPermissions;

require_once __DIR__.'/TaskUiHost.php';

final class TaskDetailsTest extends TestCase
{
    public function test_details_display_escaped_authorized_values_and_hide_unavailable_actions(): void
    {
        TaskUiHost::run(function (Application $app): void {
            $owner = TaskUiHost::account('Owner');
            $other = TaskUiHost::account('Other');
            $task = TaskUiHost::task($owner, ['description' => '<script>alert(1)</script>', 'due_date' => '2026-12-15']);
            $foreign = TaskUiHost::task($other);
            TaskUiHost::act($app, $owner, TaskPermissions::READ, TaskPermissions::UPDATE);
            $path = '/tasks/'.$task->id;
            $response = TaskUiHost::request($app, $path);
            $html = $response->getContent();
            self::assertSame(200, $response->getStatusCode(), $html);
            foreach (['Review plan', '&lt;script&gt;', 'Owner', 'Unassigned', '2026-12-15', 'Edit task'] as $visible) {
                self::assertStringContainsString($visible, $html);
            }
            self::assertStringNotContainsString('<script>alert(1)</script>', $html);
            $task->forceFill(['status' => TaskStatus::Completed])->save();
            self::assertStringNotContainsString('Edit task', TaskUiHost::request($app, $path)->getContent());
            self::assertSame(404, TaskUiHost::request($app, '/tasks/'.$foreign->id)->getStatusCode());
            $app->make(Gate::class)->define(TaskPermissions::READ, static fn (): bool => false);
            self::assertSame(403, TaskUiHost::request($app, $path)->getStatusCode());
        });
    }

    public function test_assignment_controls_and_direct_requests_enforce_task_and_account_scope(): void
    {
        TaskUiHost::run(function (Application $app): void {
            $actor = TaskUiHost::account('Assignee');
            $owner = TaskUiHost::account('Owner');
            $next = TaskUiHost::account('Next');
            $task = TaskUiHost::task($owner, ['assignee_id' => $actor->id]);
            TaskUiHost::act($app, $actor, TaskPermissions::READ, TaskPermissions::ASSIGN);
            $path = '/tasks/'.$task->id;
            self::assertStringContainsString('Change assignee', TaskUiHost::request($app, $path)->getContent());
            self::assertStringContainsString($path.'/assignment', TaskUiHost::request($app, '/tasks')->getContent());
            $app->instance('env', 'testing');
            $assign = static fn (string $id) => TaskUiHost::request($app, $path.'/assignment', 'PATCH', ['assignee_id' => $id]);
            self::assertSame(403, $assign((string) $next->id)->getStatusCode());
            $app->make(Gate::class)->define(UserPermissions::USER_READ, static fn (): bool => true);
            $success = $assign((string) $next->id);
            self::assertSame(302, $success->getStatusCode());
            self::assertStringEndsWith('/tasks', $success->headers->get('Location'));
            self::assertSame($next->id, $task->refresh()->assignee_id);
            self::assertSame(404, $assign('')->getStatusCode());
            TaskUiHost::act($app, $owner, TaskPermissions::READ, TaskPermissions::ASSIGN);
            self::assertSame(302, $assign('')->getStatusCode());
            self::assertNull($task->refresh()->assignee_id);
            self::assertSame($owner->id, $task->owner_id);
        });
    }

    public function test_status_options_follow_domain_transitions_and_submission_reauthorizes(): void
    {
        TaskUiHost::run(function (Application $app): void {
            $actor = TaskUiHost::account('Owner');
            $task = TaskUiHost::task($actor);
            TaskUiHost::act($app, $actor, TaskPermissions::READ, TaskPermissions::STATUS_UPDATE);
            $path = '/tasks/'.$task->id;
            $open = TaskUiHost::request($app, $path)->getContent();
            self::assertStringContainsString('value="in_progress"', $open);
            self::assertStringContainsString('value="completed"', $open);
            self::assertStringContainsString($path.'/status', TaskUiHost::request($app, '/tasks')->getContent());
            $app->instance('env', 'testing');
            $patch = static fn (string $status) => TaskUiHost::request($app, $path.'/status', 'PATCH', ['status' => $status]);
            self::assertSame(302, $patch('completed')->getStatusCode());
            self::assertSame(TaskStatus::Completed, $task->refresh()->status);
            self::assertNotNull($task->completed_at);
            $closed = TaskUiHost::request($app, $path)->getContent();
            self::assertStringContainsString('value="open"', $closed);
            self::assertStringNotContainsString('value="in_progress"', $closed);
            self::assertSame(302, $patch('in_progress')->getStatusCode());
            self::assertSame(TaskStatus::Completed, $task->refresh()->status);
            $app->make(Gate::class)->define(TaskPermissions::STATUS_UPDATE, static fn (): bool => false);
            self::assertSame(403, $patch('open')->getStatusCode());
        });
    }

    public function test_delete_requires_confirmation_and_preserves_soft_deleted_storage(): void
    {
        TaskUiHost::run(function (Application $app): void {
            $owner = TaskUiHost::account('Owner');
            $other = TaskUiHost::account('Other');
            $task = TaskUiHost::task($owner, ['title' => 'Completed item', 'status' => TaskStatus::Completed]);
            $foreign = TaskUiHost::task($other);
            TaskUiHost::act($app, $owner, TaskPermissions::READ, TaskPermissions::DELETE);
            $path = '/tasks/'.$task->id;
            $html = TaskUiHost::request($app, $path)->getContent();
            self::assertStringContainsString('Confirm deletion of Completed item', $html);
            self::assertStringContainsString('name="_method" value="DELETE"', $html);
            self::assertFalse($task->refresh()->trashed());
            self::assertSame(419, TaskUiHost::request($app, $path, 'DELETE', ['confirmed' => '1'])->getStatusCode());
            $app->instance('env', 'testing');
            self::assertSame(302, TaskUiHost::request($app, $path, 'DELETE')->getStatusCode());
            self::assertFalse($task->refresh()->trashed());
            $app->make(Gate::class)->define(TaskPermissions::DELETE, static fn (): bool => false);
            self::assertSame(403, TaskUiHost::request($app, $path, 'DELETE', ['confirmed' => '1'])->getStatusCode());
            $app->make(Gate::class)->define(TaskPermissions::DELETE, static fn (): bool => true);
            self::assertSame(404, TaskUiHost::request($app, '/tasks/'.$foreign->id, 'DELETE', ['confirmed' => '1'])->getStatusCode());
            $deleted = TaskUiHost::request($app, $path, 'DELETE', ['confirmed' => '1']);
            self::assertSame(302, $deleted->getStatusCode());
            self::assertStringEndsWith('/tasks', $deleted->headers->get('Location'));
            self::assertTrue($task->refresh()->trashed());
            self::assertSame(404, TaskUiHost::request($app, $path)->getStatusCode());
            self::assertStringNotContainsString('Completed item', TaskUiHost::request($app, '/tasks')->getContent());
        });
    }
}
