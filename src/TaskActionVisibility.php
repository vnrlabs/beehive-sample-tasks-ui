<?php

declare(strict_types=1);

namespace VnrLabs\Beehive\SampleTasksUi;

use VnrLabs\Beehive\PlatformHookContracts\HookArguments;
use VnrLabs\Beehive\SampleTasks\Examples\TaskActionAvailabilityFilter;

final readonly class TaskActionVisibility
{
    public function __construct(private TaskActionAvailabilityFilter $tasks) {}

    /** @param list<int> $ids IDs already returned by a protected read. */
    public function forTasks(array $ids): array
    {
        $results = $this->tasks->handle([], null, new HookArguments(['taskIds' => array_map(strval(...), $ids)]));

        return array_map(static fn (array $result): array => $result['sample_tasks'], $results);
    }
}
