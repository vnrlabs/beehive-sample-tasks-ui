<?php

declare(strict_types=1);

use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Foundation\Application;
use PHPUnit\Framework\TestCase;
use VnrLabs\Beehive\SampleTasks\TaskPermissions;

require_once __DIR__.'/TaskUiHost.php';

final class TaskListingTest extends TestCase
{
    public function test_listing_preserves_protected_scope_and_validated_page_filters(): void
    {
        TaskUiHost::run(function (Application $app): void {
            $owner = TaskUiHost::account('Owner');
            $other = TaskUiHost::account('Other');
            TaskUiHost::act($app, $owner, TaskPermissions::READ);
            foreach (range(1, 26) as $i) {
                TaskUiHost::task($owner, ['title' => 'Visible draft '.$i, 'assignee_id' => $other->id]);
            }
            TaskUiHost::task($other, ['title' => 'PRIVATE DRAFT']);
            $deleted = TaskUiHost::task($owner, ['title' => 'Deleted draft']);
            $deleted->delete();
            $get = static fn (string $query) => TaskUiHost::request($app, '/tasks'.$query);
            $response = $get('?q=Other&quick=created&sort=assignee_name');
            $html = $response->getContent();
            self::assertSame(200, $response->getStatusCode(), $html);
            self::assertStringContainsString('Visible draft 26', $html);
            self::assertStringContainsString('q=Other', $html);
            self::assertStringContainsString('page=2', $html);
            self::assertStringNotContainsString('PRIVATE DRAFT', $html);
            self::assertStringNotContainsString('Deleted draft', $html);
            self::assertStringContainsString('Visible draft 1', $get('?q=Other&quick=created&page=2')->getContent());
            self::assertStringContainsString('No tasks match', $get('?quick=assigned')->getContent());
            self::assertSame(422, $get('?per_page=101')->getStatusCode());
            self::assertSame(422, $get('?owner=001')->getStatusCode());
            self::assertSame(422, $get('?quick=created&owner='.$other->id)->getStatusCode());
            $app->make(Gate::class)->define(TaskPermissions::READ, static fn (): bool => false);
            self::assertSame(403, $get('')->getStatusCode());
        });
    }
}
