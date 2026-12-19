<?php

declare(strict_types=1);

namespace VnrLabs\Beehive\SampleTasksUi;

use VnrLabs\Beehive\SampleTasks\Omitted;
use VnrLabs\Beehive\SampleTasks\TaskPriority;
use VnrLabs\Beehive\SampleTasks\UpdateTaskData;

final class UpdateTaskRequest extends TaskFormRequest
{
    public function rules(): array
    {
        return ['title' => ['sometimes', 'required', 'string', 'max:255']] + parent::rules()
            + ['assignee_id' => ['prohibited']];
    }

    public function taskData(): UpdateTaskData
    {
        $values = $this->validated();

        return new UpdateTaskData(
            title: $values['title'] ?? Omitted::Field,
            description: array_key_exists('description', $values) ? $values['description'] : Omitted::Field,
            priority: isset($values['priority']) ? TaskPriority::from($values['priority']) : Omitted::Field,
            dueDate: array_key_exists('due_date', $values) ? $values['due_date'] : Omitted::Field,
            extensions: $values['extensions'] ?? [],
        );
    }
}
