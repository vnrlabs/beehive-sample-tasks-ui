<form method="get" action="{{ route('sample-tasks-ui.tasks.index') }}" class="grid gap-4 rounded-lg border border-slate-200 bg-white p-4">
    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <label>{{ __('sample-tasks-ui::tasks.search') }}
            <input name="q" value="{{ $values['q'] ?? '' }}" maxlength="255" type="search" class="block w-full rounded border border-slate-400 px-3 py-2">
        </label>
        <label>{{ __('sample-tasks-ui::tasks.quick') }}
            <select name="quick" class="block w-full rounded border border-slate-400 px-3 py-2">
                @foreach (['all', 'assigned', 'created', 'unassigned', 'overdue'] as $quick)
                    <option value="{{ $quick }}" @selected(($values['quick'] ?? 'all') === $quick)>{{ __('sample-tasks-ui::tasks.'.$quick) }}</option>
                @endforeach
            </select>
        </label>
        @foreach (['status' => \VnrLabs\Beehive\SampleTasks\TaskStatus::cases(), 'priority' => \VnrLabs\Beehive\SampleTasks\TaskPriority::cases()] as $field => $options)
            <label>{{ __('sample-tasks-ui::tasks.'.$field) }}
                <select name="{{ $field }}[]" multiple class="block w-full rounded border border-slate-400 px-3 py-2">
                    @foreach ($options as $option)
                        <option value="{{ $option->value }}" @selected(in_array($option->value, $values[$field] ?? [], true))>{{ __('sample-tasks-ui::tasks.'.$option->value) }}</option>
                    @endforeach
                </select>
            </label>
        @endforeach
    </div>
    <details @if (array_intersect(array_keys($values), ['owner','assignee','unassigned','overdue','due_from','due_through','created_from','created_through'])) open @endif>
        <summary class="cursor-pointer">{{ __('sample-tasks-ui::tasks.advanced') }}</summary>
        <div class="mt-2 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            @foreach (['owner','assignee'] as $role)
                <x-sample-tasks-ui::account-select :name="$role" :label="__('sample-tasks-ui::tasks.'.$role)" context="listing"
                    :selected="$values[$role] ?? null" :searchable="$accountSearch" />
            @endforeach
            @foreach (['due_from','due_through','created_from','created_through'] as $date)
                <label>{{ __('sample-tasks-ui::tasks.'.$date) }}
                    <input type="date" name="{{ $date }}" value="{{ $values[$date] ?? '' }}" class="block w-full rounded border border-slate-400 px-3 py-2">
                </label>
            @endforeach
            @foreach (['unassigned','overdue'] as $flag)
                <label><input type="checkbox" name="{{ $flag }}" value="1" @checked($values[$flag] ?? false)> {{ __('sample-tasks-ui::tasks.'.$flag) }}</label>
            @endforeach
        </div>
    </details>
    <x-ui-shell::ui-slot name="sample-tasks-ui.task.list.filters" :arguments="[
        'extensions' => $filters->extensions, 'sort' => $filters->sort, 'direction' => $filters->direction,
    ]" />
    <div class="flex flex-wrap items-end gap-3">
        <label>{{ __('sample-tasks-ui::tasks.sort') }}
            <select name="sort" class="block rounded border border-slate-400 px-3 py-2">
                @foreach (['created_at','title','priority','due_date','status','owner_name','assignee_name'] as $sort)
                    <option value="{{ $sort }}" @selected($filters->sort === $sort)>{{ __('sample-tasks-ui::tasks.'.$sort) }}</option>
                @endforeach
                @foreach ($contributions as $contribution)
                    @if ($contribution->sortable)
                        <option value="{{ $contribution->key }}" @selected($filters->sort === $contribution->key)>{{ __($contribution->label) }}</option>
                    @endif
                @endforeach
            </select>
        </label>
        <label>{{ __('sample-tasks-ui::tasks.direction') }}
            <select name="direction" class="block rounded border border-slate-400 px-3 py-2">
                @foreach (['desc','asc'] as $direction)
                    <option value="{{ $direction }}" @selected($filters->direction === $direction)>{{ __('sample-tasks-ui::tasks.'.$direction) }}</option>
                @endforeach
            </select>
        </label>
        <label>{{ __('sample-tasks-ui::tasks.per_page') }}
            <select name="per_page" class="block rounded border border-slate-400 px-3 py-2">
                @foreach ($pageSizes as $size)
                    <option value="{{ $size }}" @selected($filters->perPage === $size)>{{ $size }}</option>
                @endforeach
            </select>
        </label>
        <button class="rounded bg-slate-900 px-4 py-2 text-white">{{ __('sample-tasks-ui::tasks.apply') }}</button>
        <a class="px-2 py-2 underline" href="{{ route('sample-tasks-ui.tasks.index') }}">{{ __('sample-tasks-ui::tasks.clear') }}</a>
    </div>
</form>
