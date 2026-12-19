<?php

declare(strict_types=1);

namespace VnrLabs\Beehive\SampleTasksUi;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;
use VnrLabs\Beehive\SampleTasks\TaskPriority;

abstract class TaskFormRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:65535'],
            'due_date' => ['nullable', 'date_format:Y-m-d'],
            'extensions' => ['nullable', 'array', 'max:32'],
            'priority' => ['sometimes', 'required', Rule::enum(TaskPriority::class)],
            ...array_fill_keys(['id', 'owner', 'owner_id', 'status', 'completed_at', 'created_at', 'updated_at', 'deleted_at'], ['prohibited']),
        ];
    }

    public function oldFields(): array
    {
        return array_filter($this->only(['title', 'description', 'due_date', 'priority', 'assignee_id']),
            static fn (mixed $value): bool => is_string($value) || is_int($value) || $value === null)
            + app(ExtensionOldInput::class)->fromForm($this);
    }

    protected function failedValidation(Validator $validator): never
    {
        if ($this->expectsJson()) {
            parent::failedValidation($validator);
        }

        throw new HttpResponseException(back()->withErrors($validator)->withInput($this->oldFields()));
    }
}
