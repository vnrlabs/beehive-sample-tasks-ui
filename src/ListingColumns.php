<?php

declare(strict_types=1);

namespace VnrLabs\Beehive\SampleTasksUi;

use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Contracts\Container\Container;
use Illuminate\View\Factory;
use InvalidArgumentException;
use Throwable;
use VnrLabs\Beehive\PlatformHookContracts\HookArguments;
use VnrLabs\Beehive\PlatformHookContracts\HookDispatcher;
use VnrLabs\Beehive\SampleTasks\TaskData;

final readonly class ListingColumns
{
    public function __construct(private Container $app, private Gate $gate, private Factory $views) {}

    /** @param list<TaskData> $tasks @return list<TaskListingColumn> */
    public function resolve(array $tasks): array
    {
        if (! $this->app->bound(HookDispatcher::class)) {
            return [];
        }
        $ids = array_column($tasks, 'id');

        try {
            $columns = $this->app->make(HookDispatcher::class)->applyFilters(
                'sample-tasks-ui.task.list.columns',
                [],
                new HookArguments(['taskIds' => array_map(strval(...), $ids)]),
            );
            if (! is_array($columns) || ! array_is_list($columns) || count($columns) > 24) {
                throw new InvalidArgumentException;
            }
            $resolved = [];
            foreach ($columns as $column) {
                if (! $column instanceof TaskListingColumn || $column->ability === '') {
                    throw new InvalidArgumentException;
                }
                if ($column->ability !== null && ! $this->gate->allows($column->ability)) {
                    continue;
                }
                $integrated = $column->namespace !== null && $column->field !== null;
                if (! preg_match('/\A[a-z][a-z0-9-]*(?:\.[a-z][a-z0-9_-]*){2,}\z/', $column->key)
                    || strlen($column->key) > 128 || isset($resolved[$column->key])
                    || ! preg_match('/\A[a-zA-Z0-9_-]+::[a-zA-Z0-9_.-]+\z/', $column->label)
                    || ! preg_match('/\A[a-zA-Z0-9_-]+::[a-zA-Z0-9_-]+(?:[.\/][a-zA-Z0-9_-]+)*\z/', $column->view)
                    || ! $this->views->exists($column->view)
                    || ! str_ends_with($this->views->getFinder()->find($column->view), '.blade.php')
                    || (($column->namespace !== null || $column->field !== null) && ! $integrated)
                    || ($integrated && ($column->values !== [] || $column->key !== $column->namespace.'.'.$column->field))
                    || ($column->sortable && ! $integrated)
                    || array_diff_key($column->values, array_fill_keys($ids, true)) !== []
                    || array_filter($column->values, static fn (mixed $value): bool => ! self::safeValue($value)) !== []) {
                    throw new InvalidArgumentException;
                }
                $resolved[$column->key] = $column;
            }

            return array_values($resolved);
        } catch (Throwable) {
            throw new InvalidArgumentException('sample-tasks-ui::tasks.invalid_columns');
        }
    }

    public static function value(TaskListingColumn $column, TaskData $task): bool|float|int|string|null
    {
        $value = $column->namespace === null
            ? ($column->values[$task->id] ?? null)
            : ($task->extensions[$column->namespace][$column->field] ?? null);

        return self::safeValue($value) ? $value : null;
    }

    private static function safeValue(mixed $value): bool
    {
        return $value === null || is_bool($value) || is_int($value) || (is_float($value) && is_finite($value))
            || (is_string($value) && strlen($value) <= 4096 && mb_check_encoding($value, 'UTF-8') && ! str_contains($value, "\0"));
    }
}
