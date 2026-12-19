<?php

declare(strict_types=1);

use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Foundation\Application;
use PHPUnit\Framework\TestCase;
use VnrLabs\Beehive\SampleTasks\TaskPermissions;
use VnrLabs\Beehive\SampleTasks\TaskStatus;
use VnrLabs\Beehive\UserManagement\UserPermissions;

require_once __DIR__.'/TaskUiHost.php';

final class AccountOptionsTest extends TestCase
{
    public function test_account_options_are_bounded_and_authorized_for_each_task_context(): void
    {
        TaskUiHost::run(function (Application $app): void {
            $actor = TaskUiHost::account('Operator');
            $target = TaskUiHost::account('Archived operator', false);
            $own = TaskUiHost::task($actor);
            $closed = TaskUiHost::task($actor, ['status' => TaskStatus::Completed]);
            $foreign = TaskUiHost::task($target);
            foreach (range(1, 22) as $i) {
                TaskUiHost::account('Eligible '.$i);
            }
            TaskUiHost::act($app, $actor, TaskPermissions::READ, TaskPermissions::CREATE, TaskPermissions::ASSIGN);
            $get = static fn (string $query) => TaskUiHost::request($app, '/tasks/user-options?'.$query, json: true);
            self::assertSame(403, $get('context=create')->getStatusCode());
            $app->make(Gate::class)->define(UserPermissions::USER_READ, static fn (): bool => true);
            $response = $get('context=create&q=Eligible');
            self::assertSame(200, $response->getStatusCode(), $response->getContent());
            $first = json_decode($response->getContent(), true, flags: JSON_THROW_ON_ERROR);
            self::assertCount(20, $first['options']);
            self::assertTrue($first['has_more']);
            self::assertSame(['id', 'name'], array_keys($first['options'][0]));
            self::assertCount(2, json_decode($get('context=create&q=Eligible&page=2')->getContent(), true)['options']);
            self::assertSame([], json_decode($get('context=create&q=Archived')->getContent(), true)['options']);
            self::assertSame([['id' => $target->id, 'name' => $target->name]], json_decode($get('context=listing&q=Archived')->getContent(), true)['options']);
            self::assertSame(200, $get('context=assignment&task='.$own->id)->getStatusCode());
            self::assertSame(403, $get('context=assignment&task='.$closed->id)->getStatusCode());
            self::assertSame(404, $get('context=assignment&task='.$foreign->id)->getStatusCode());
            self::assertSame(422, $get('context=create&task='.$own->id)->getStatusCode());
            self::assertSame(422, $get('context=listing&page=1001')->getStatusCode());
        });
    }
}
