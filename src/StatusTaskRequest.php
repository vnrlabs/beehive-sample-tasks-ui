<?php

declare(strict_types=1);

namespace VnrLabs\Beehive\SampleTasksUi;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use VnrLabs\Beehive\SampleTasks\TaskStatus;

final class StatusTaskRequest extends FormRequest
{
    public function rules(): array
    {
        return ['status' => ['required', Rule::enum(TaskStatus::class)]];
    }

    public function status(): TaskStatus
    {
        return TaskStatus::from($this->validated('status'));
    }
}
