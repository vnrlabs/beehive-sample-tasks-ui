@props(['action', 'task' => null, 'actor' => null, 'accountSearch' => false])

@if ($errors->any())
    <ul role="alert" class="mb-4 rounded border border-red-200 bg-red-50 p-3 text-red-900">
        @foreach ($errors->all() as $error)
            <li>{{ $error }}</li>
        @endforeach
    </ul>
@endif
<form method="post" action="{{ $action }}" class="grid max-w-2xl gap-4 rounded-lg border border-slate-200 bg-white p-5">
    @csrf
    @if ($task !== null) @method('PATCH') @endif
    <dl class="grid grid-cols-2 gap-3">
        <div>
            <dt class="text-sm font-medium">{{ __('sample-tasks-ui::tasks.owner') }}</dt>
            <dd>
                @if ($task === null) {{ $actor }}
                @else <x-sample-tasks-ui::account-reference :identifier="$task->ownerId" :name="$task->ownerName" />
                @endif
            </dd>
        </div>
        <div>
            <dt class="text-sm font-medium">{{ __('sample-tasks-ui::tasks.status') }}</dt>
            <dd>{{ __('sample-tasks-ui::tasks.'.($task?->status->value ?? 'open')) }}</dd>
        </div>
    </dl>
    <label>{{ __('sample-tasks-ui::tasks.title') }}
        <input name="title" value="{{ old('title', $task?->title) }}" required maxlength="255" class="block w-full rounded border border-slate-400 px-3 py-2">
    </label>
    <label>{{ __('sample-tasks-ui::tasks.description') }}
        <textarea name="description" rows="4" class="block w-full rounded border border-slate-400 px-3 py-2">{{ old('description', $task?->description) }}</textarea>
    </label>
    <div class="grid gap-3 sm:grid-cols-2">
        <label>{{ __('sample-tasks-ui::tasks.priority') }}
            <select name="priority" class="block w-full rounded border border-slate-400 px-3 py-2">
                @foreach (\VnrLabs\Beehive\SampleTasks\TaskPriority::cases() as $priority)
                    <option value="{{ $priority->value }}" @selected(old('priority', $task?->priority->value ?? 'normal') === $priority->value)>{{ __('sample-tasks-ui::tasks.'.$priority->value) }}</option>
                @endforeach
            </select>
        </label>
        <label>{{ __('sample-tasks-ui::tasks.due_date') }}
            <input name="due_date" type="date" value="{{ old('due_date', $task?->dueDate) }}" class="block w-full rounded border border-slate-400 px-3 py-2">
        </label>
    </div>
    @if ($task === null)
        <x-sample-tasks-ui::account-select name="assignee_id" :label="__('sample-tasks-ui::tasks.assignee')" context="create"
            :selected="$accountSearch ? old('assignee_id') : null" :searchable="$accountSearch" />
    @endif
    <x-ui-shell::ui-slot name="sample-tasks-ui.task.form.fields" :arguments="[
        'operation' => $task === null ? 'create' : 'update',
        'taskId' => $task === null ? null : (string) $task->id,
    ]" />
    {{ $slot }}
    <button class="w-fit rounded bg-slate-900 px-4 py-2 text-white">{{ __('sample-tasks-ui::tasks.save') }}</button>
</form>
