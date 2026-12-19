<?php

declare(strict_types=1);

namespace VnrLabs\Beehive\SampleTasksUi;

use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use RuntimeException;
use VnrLabs\Beehive\SampleTasks\Task;
use VnrLabs\Beehive\SampleTasks\TaskPermissions;
use VnrLabs\Beehive\SampleTasks\TaskPolicy;
use VnrLabs\Beehive\SampleTasks\TaskService;
use VnrLabs\Beehive\UserManagement\UserPermissions;
use VnrLabs\Beehive\UserManagement\UserPolicy;

final class TaskController
{
    public function index(ListingRequest $request, TaskService $service, Gate $gate, TaskActionVisibility $actions, ListingColumns $columns): View|Response
    {
        try {
            $filters = $request->filters();
            $tasks = $service->list($filters);
            $contributions = $columns->resolve($tasks->items());
        } catch (InvalidArgumentException|ValidationException) {
            return response()->view('sample-tasks-ui::tasks.invalid-filters', [], 422);
        } catch (RuntimeException $failure) {
            if ($failure->getMessage() !== 'sample-tasks::tasks.list_query_failed') {
                throw $failure;
            }

            return response()->view('sample-tasks-ui::tasks.feedback', ['message' => __($failure->getMessage())], 500);
        }
        $values = $request->safe()->except(['page']);
        $tasks->appends($values);
        $account = config('user-management.model');

        return TaskViews::render('list', [
            'tasks' => $tasks, 'values' => $values, 'filters' => $filters,
            'columns' => array_keys(array_filter(config('sample-tasks-ui.listing.columns'))),
            'pageSizes' => ListingRequest::pageSizes(),
            'contributions' => $contributions,
            'actions' => $actions->forTasks($tasks->pluck('id')->all()),
            'canCreate' => $gate->allows(TaskPermissions::CREATE) && $gate->allows(TaskPolicy::CREATE, Task::class),
            'accountSearch' => $gate->allows(UserPermissions::USER_READ) && $gate->allows(UserPolicy::LIST, $account),
        ]);
    }

    public function create(Request $request, Gate $gate): View
    {
        $gate->authorize(TaskPermissions::CREATE);
        $gate->authorize(TaskPolicy::CREATE, Task::class);

        return TaskViews::render('create', [
            'actor' => $request->user()->name ?? $request->user()->getAuthIdentifier(),
            'accountSearch' => $gate->allows(TaskPermissions::ASSIGN) && $gate->allows(UserPermissions::USER_READ)
                && $gate->allows(UserPolicy::LIST, config('user-management.model')),
        ]);
    }

    public function store(CreateTaskRequest $request, TaskService $service, TaskMutationResponse $response): RedirectResponse|Response
    {
        return $response->run(fn () => $service->create($request->taskData()), 'created_notice', $request->oldFields(...));
    }

    public function userOptions(UserOptionsRequest $request, AccountOptions $accounts): JsonResponse
    {
        return response()->json($accounts->lookup($request->validated()))
            ->header('Cache-Control', 'private, no-store');
    }

    public function show(int $task, TaskService $service, TaskActionVisibility $actions, Gate $gate): View
    {
        $data = $service->get($task);

        return TaskViews::render('show', [
            'task' => $data, 'actions' => $actions->forTasks([$task])[$task] ?? [],
            'accountSearch' => $gate->allows(UserPermissions::USER_READ) && $gate->allows(UserPolicy::LIST, config('user-management.model')),
        ]);
    }

    public function edit(int $task, TaskService $service, TaskActionVisibility $actions): View
    {
        $data = $service->get($task);
        abort_unless($actions->forTasks([$task])[$task]['can_update'] ?? false, 403);

        return TaskViews::render('edit', ['task' => $data]);
    }

    public function update(int $task, UpdateTaskRequest $request, TaskService $service, TaskMutationResponse $response): RedirectResponse|Response
    {
        return $response->run(fn () => $service->update($task, $request->taskData()), 'updated_notice', $request->oldFields(...));
    }

    public function assignment(int $task, AssignTaskRequest $request, TaskService $service, TaskMutationResponse $response): RedirectResponse|Response
    {
        return $response->run(fn () => $service->assign($task, $request->assignee()), 'assigned_notice');
    }

    public function status(int $task, StatusTaskRequest $request, TaskService $service, TaskMutationResponse $response): RedirectResponse|Response
    {
        return $response->run(fn () => $service->updateStatus($task, $request->status()), 'status_notice');
    }

    public function destroy(int $task, DeleteTaskRequest $request, TaskService $service, TaskMutationResponse $response): RedirectResponse|Response
    {
        return $response->run(fn () => $service->delete($task), 'deleted_notice', show: false);
    }
}
