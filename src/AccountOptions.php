<?php

declare(strict_types=1);

namespace VnrLabs\Beehive\SampleTasksUi;

use Illuminate\Contracts\Auth\Access\Gate;
use VnrLabs\Beehive\SampleTasks\Task;
use VnrLabs\Beehive\SampleTasks\TaskPermissions;
use VnrLabs\Beehive\SampleTasks\TaskPolicy;
use VnrLabs\Beehive\SampleTasks\TaskService;
use VnrLabs\Beehive\UserManagement\UserData;
use VnrLabs\Beehive\UserManagement\UserFilters;
use VnrLabs\Beehive\UserManagement\UserService;

final readonly class AccountOptions
{
    public function __construct(
        private Gate $gate,
        private TaskService $tasks,
        private TaskActionVisibility $actions,
        private UserService $users,
    ) {}

    public function lookup(array $input): array
    {
        $context = $input['context'];
        if ($context === 'create') {
            $this->gate->authorize(TaskPermissions::CREATE);
            $this->gate->authorize(TaskPolicy::CREATE, Task::class);
            $this->gate->authorize(TaskPermissions::ASSIGN);
        } elseif ($context === 'assignment') {
            $task = $this->tasks->get((int) $input['task']);
            abort_unless($this->actions->forTasks([$task->id])[$task->id]['can_assign'] ?? false, 403);
        } else {
            $this->gate->authorize(TaskPermissions::READ);
        }

        $page = $this->users->list(new UserFilters(
            search: $input['q'] ?? null, active: $context === 'listing' ? null : true,
            perPage: 20, page: (int) ($input['page'] ?? 1),
        ));

        return [
            'options' => $page->getCollection()->map(static fn (UserData $user): array => ['id' => $user->id, 'name' => $user->name])->values()->all(),
            'has_more' => $page->hasMorePages() && $page->currentPage() < 1000,
        ];
    }
}
