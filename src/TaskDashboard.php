<?php

declare(strict_types=1);

namespace VnrLabs\Beehive\SampleTasksUi;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Auth\Access\Gate;
use VnrLabs\Beehive\PlatformHookContracts\FilterHook;
use VnrLabs\Beehive\SampleTasks\TaskPermissions;
use VnrLabs\Beehive\SampleTasks\TaskService;
use VnrLabs\Beehive\UiShell\UiSection;

final readonly class TaskDashboard implements FilterHook
{
    public function __construct(private Gate $gate, private TaskService $tasks) {}

    public function priority(): int
    {
        return 30;
    }

    public function handle(mixed $value, mixed ...$args): mixed
    {
        if (! is_array($value) || config('sample-tasks-ui.dashboard.enabled') !== true || ! $this->gate->allows(TaskPermissions::READ)) {
            return $value;
        }
        try {
            $summary = $this->tasks->summary();
        } catch (AuthorizationException) {
            return $value;
        }

        $value[] = new UiSection('sample-tasks-ui::tasks.dashboard', ['summary' => $summary], TaskPermissions::READ);

        return $value;
    }
}
