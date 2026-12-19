<?php

declare(strict_types=1);

namespace VnrLabs\Beehive\SampleTasksUi;

use Illuminate\Foundation\Http\FormRequest;

final class AssignTaskRequest extends FormRequest
{
    public function rules(): array
    {
        return ['assignee_id' => ['present', 'nullable', 'string', 'max:255']];
    }

    public function assignee(): int|string|null
    {
        return AccountKey::fromInput($this->validated('assignee_id'), 'assignee_id');
    }
}
