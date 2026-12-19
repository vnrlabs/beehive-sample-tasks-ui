<?php

declare(strict_types=1);

namespace VnrLabs\Beehive\SampleTasksUi;

use VnrLabs\Beehive\SampleTasks\CreateTaskData;
use VnrLabs\Beehive\SampleTasks\TaskPriority;

final class CreateTaskRequest extends TaskFormRequest
{
    public function rules(): array
    {
        return parent::rules() + ['assignee_id' => ['nullable', 'string', 'max:255']];
    }

    public function taskData(): CreateTaskData
    {
        $values = $this->validated();

        return new CreateTaskData(
            $values['title'],
            $values['description'] ?? null,
            isset($values['priority']) ? TaskPriority::from($values['priority']) : TaskPriority::Normal,
            $values['due_date'] ?? null,
            extensions: $values['extensions'] ?? [],
            assigneeId: AccountKey::fromInput($values['assignee_id'] ?? null, 'assignee_id'),
        );
    }
}
