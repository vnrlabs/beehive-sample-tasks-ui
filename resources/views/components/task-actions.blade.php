@props(['task', 'actions', 'accountSearch'])

<div class="flex flex-wrap items-start gap-3">
    @if ($actions['can_update'] ?? false)
        <a class="underline" href="{{ route('sample-tasks-ui.tasks.edit', ['task' => $task->id]) }}">{{ __('sample-tasks-ui::tasks.edit') }}</a>
    @endif
    @if ($actions['can_assign'] ?? false)
        <details>
            <summary class="cursor-pointer underline">{{ __('sample-tasks-ui::tasks.assign') }}</summary>
            <form method="post" action="{{ route('sample-tasks-ui.tasks.assignment', ['task' => $task->id]) }}" class="mt-2 grid min-w-48 gap-2">
                @csrf
                @method('PATCH')
                <x-sample-tasks-ui::account-select name="assignee_id" :label="__('sample-tasks-ui::tasks.assignee')" context="assignment"
                    :task="$task->id" :selected="$task->assigneeId" :selected-label="$task->assigneeName" :searchable="$accountSearch" />
                <button class="w-fit rounded bg-slate-900 px-3 py-1 text-white">{{ __('sample-tasks-ui::tasks.save_assignment') }}</button>
            </form>
        </details>
    @endif
    @if (!empty($actions['allowed_statuses']))
        <details>
            <summary class="cursor-pointer underline">{{ __('sample-tasks-ui::tasks.change_status') }}</summary>
            <form method="post" action="{{ route('sample-tasks-ui.tasks.status', ['task' => $task->id]) }}" class="mt-2 grid min-w-48 gap-2">
                @csrf
                @method('PATCH')
                <label>{{ __('sample-tasks-ui::tasks.status') }}
                    <select name="status" class="block w-full rounded border border-slate-400 px-3 py-2">
                        @foreach ($actions['allowed_statuses'] as $status)
                            <option value="{{ $status }}">{{ __('sample-tasks-ui::tasks.'.$status) }}</option>
                        @endforeach
                    </select>
                </label>
                <button class="w-fit rounded bg-slate-900 px-3 py-1 text-white">{{ __('sample-tasks-ui::tasks.save') }}</button>
            </form>
        </details>
    @endif
    @if ($actions['can_delete'] ?? false)
        <details>
            <summary class="cursor-pointer text-red-800 underline">{{ __('sample-tasks-ui::tasks.delete') }}</summary>
            <form method="post" action="{{ route('sample-tasks-ui.tasks.destroy', ['task' => $task->id]) }}" class="mt-2 grid min-w-48 gap-2">
                @csrf
                @method('DELETE')
                <label>
                    <input type="checkbox" name="confirmed" value="1" required>
                    {{ __('sample-tasks-ui::tasks.confirm_delete', ['title' => $task->title]) }}
                </label>
                <button class="w-fit rounded bg-red-800 px-3 py-1 text-white">{{ __('sample-tasks-ui::tasks.delete') }}</button>
            </form>
        </details>
    @endif
</div>
