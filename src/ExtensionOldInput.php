<?php

declare(strict_types=1);

namespace VnrLabs\Beehive\SampleTasksUi;

use Illuminate\Contracts\Auth\Access\Gate;
use Throwable;
use VnrLabs\Beehive\SampleTasks\Task;
use VnrLabs\Beehive\SampleTasks\TaskPermissions;
use VnrLabs\Beehive\SampleTasks\TaskPolicy;
use VnrLabs\Beehive\SampleTasks\TaskService;
use VnrLabs\Beehive\UiShell\UiSlot;

final readonly class ExtensionOldInput
{
    public function __construct(private Gate $gate, private UiSlot $slots, private TaskService $tasks, private TaskActionVisibility $actions) {}

    public function fromForm(TaskFormRequest $request): array
    {
        $input = $request->input('extensions');
        if (! is_array($input) || $input === []) {
            return [];
        }

        $id = $request->route('task');
        try {
            if ($id === null) {
                $this->gate->authorize(TaskPermissions::CREATE);
                $this->gate->authorize(TaskPolicy::CREATE, Task::class);
            } else {
                $task = $this->tasks->get((int) $id);
                if (! ($this->actions->forTasks([$task->id])[$task->id]['can_update'] ?? false)) {
                    return [];
                }
                $id = (string) $task->id;
            }
            $sections = $this->slots->sections('sample-tasks-ui.task.form.fields', [
                'operation' => $id === null ? 'create' : 'update',
                'taskId' => $id,
            ]);
        } catch (Throwable) {
            return [];
        }

        $safe = [];
        foreach ($sections as $section) {
            $approved = $section->data['safeOldInput'] ?? [];
            if (! is_array($approved)) {
                continue;
            }
            foreach ($approved as $namespace => $fields) {
                if (! is_string($namespace) || ! preg_match('/\A[a-z][a-z0-9-]*(?:\.[a-z][a-z0-9-]*)+\z/', $namespace)
                    || ! is_array($fields) || ! is_array($input[$namespace] ?? null)) {
                    continue;
                }
                foreach ($fields as $field) {
                    if (! is_string($field) || ! preg_match('/\A[a-zA-Z][a-zA-Z0-9_-]{0,63}\z/', $field)
                        || preg_match('/password|passwd|credential|token|secret|api[_-]?key|private[_-]?key/i', $field)) {
                        continue;
                    }
                    $value = $input[$namespace][$field] ?? null;
                    if (is_string($value) && strlen($value) <= 255 && mb_check_encoding($value, 'UTF-8') && ! str_contains($value, "\0")) {
                        $safe[$namespace][$field] = $value;
                    }
                }
            }
        }

        return $safe === [] ? [] : ['extensions' => $safe];
    }
}
