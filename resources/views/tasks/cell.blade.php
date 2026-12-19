@switch($column)
    @case('title')
        <a class="font-medium underline" href="{{ route('sample-tasks-ui.tasks.show', ['task' => $task->id]) }}">{{ $task->title }}</a>
        @break
    @case('status')
    @case('priority')
        {{ __('sample-tasks-ui::tasks.'.$task->$column->value) }}
        @break
    @case('owner')
        <x-sample-tasks-ui::account-reference :identifier="$task->ownerId" :name="$task->ownerName" />
        @break
    @case('assignee')
        <x-sample-tasks-ui::account-reference :identifier="$task->assigneeId" :name="$task->assigneeName" />
        @break
    @default
        {{ match ($column) {
            'id' => $task->id, 'description' => $task->description,
            'due_date' => $task->dueDate, 'created_at' => $task->createdAt,
            'updated_at' => $task->updatedAt, 'completed_at' => $task->completedAt,
            default => null,
        } ?? __('sample-tasks-ui::tasks.not_set') }}
@endswitch
