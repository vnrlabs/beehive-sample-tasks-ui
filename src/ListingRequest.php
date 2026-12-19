<?php

declare(strict_types=1);

namespace VnrLabs\Beehive\SampleTasksUi;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use VnrLabs\Beehive\SampleTasks\TaskFilters;
use VnrLabs\Beehive\SampleTasks\TaskPriority;
use VnrLabs\Beehive\SampleTasks\TaskStatus;

final class ListingRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:255'],
            'quick' => ['nullable', Rule::in(['all', 'assigned', 'created', 'unassigned', 'overdue'])],
            'status' => ['nullable', 'array', 'max:4'],
            'status.*' => [Rule::enum(TaskStatus::class)],
            'priority' => ['nullable', 'array', 'max:4'],
            'priority.*' => [Rule::enum(TaskPriority::class)],
            'owner' => ['nullable', 'string', 'max:255'],
            'assignee' => ['nullable', 'string', 'max:255'],
            'unassigned' => ['sometimes', 'boolean'],
            'overdue' => ['sometimes', 'boolean'],
            'due_from' => ['nullable', 'date_format:Y-m-d'],
            'due_through' => ['nullable', 'date_format:Y-m-d', ...($this->filled('due_from') ? ['after_or_equal:due_from'] : [])],
            'created_from' => ['nullable', 'date_format:Y-m-d'],
            'created_through' => ['nullable', 'date_format:Y-m-d', ...($this->filled('created_from') ? ['after_or_equal:created_from'] : [])],
            'sort' => ['nullable', 'string', 'max:128', 'regex:/\A(?:[a-z][a-z0-9_]*|[a-z][a-z0-9-]*(?:\.[a-z][a-z0-9_-]*){2,})\z/'],
            'extensions' => ['nullable', 'array', 'max:32'],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
            'per_page' => ['nullable', 'integer', Rule::in(self::pageSizes())],
            'page' => ['sometimes', 'integer', 'min:1', 'max:'.intdiv(PHP_INT_MAX, 100)],
        ];
    }

    protected function failedValidation(Validator $validator): never
    {
        if ($this->expectsJson()) {
            parent::failedValidation($validator);
        }

        throw new HttpResponseException(response()->view('sample-tasks-ui::tasks.invalid-filters', [], 422));
    }

    public static function pageSizes(): array
    {
        return array_values(array_filter(config('sample-tasks-ui.listing.page_sizes'),
            static fn (mixed $size): bool => is_int($size) && $size >= 1 && $size <= config('sample-tasks.pagination.max_per_page')));
    }

    public function filters(): TaskFilters
    {
        $values = $this->validated();
        $quick = $values['quick'] ?? 'all';
        $default = config('sample-tasks-ui.listing.per_page');
        $id = $this->user()->getAuthIdentifier();
        $owner = AccountKey::fromInput($values['owner'] ?? null, 'owner');
        $assignee = AccountKey::fromInput($values['assignee'] ?? null, 'assignee');

        if (($quick === 'created' && $owner !== null && $owner !== $id)
            || ($quick === 'assigned' && $assignee !== null && $assignee !== $id)) {
            throw ValidationException::withMessages(['quick' => __('sample-tasks-ui::tasks.invalid_filters')]);
        }

        return new TaskFilters(
            search: $values['q'] ?? null,
            statuses: array_values(array_map(TaskStatus::from(...), $values['status'] ?? [])),
            priorities: array_values(array_map(TaskPriority::from(...), $values['priority'] ?? [])),
            ownerId: $quick === 'created' ? $id : $owner,
            assigneeId: $quick === 'assigned' ? $id : $assignee,
            unassigned: $quick === 'unassigned' || $this->boolean('unassigned'),
            dueFrom: $values['due_from'] ?? null,
            dueThrough: $values['due_through'] ?? null,
            overdue: $quick === 'overdue' || $this->boolean('overdue'),
            createdFrom: $values['created_from'] ?? null,
            createdThrough: $values['created_through'] ?? null,
            sort: $values['sort'] ?? 'created_at',
            direction: $values['direction'] ?? 'desc',
            perPage: isset($values['per_page']) ? (int) $values['per_page'] : min($default, config('sample-tasks.pagination.max_per_page')),
            page: (int) ($values['page'] ?? 1),
            extensions: $values['extensions'] ?? [],
        );
    }
}
