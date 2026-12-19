@props(['name', 'label', 'context', 'task' => null, 'selected' => null, 'selectedLabel' => null, 'searchable' => true])

@php($accountSearchId = 'task-account-'.\Illuminate\Support\Str::uuid())

<div data-task-account="{{ $searchable ? route('sample-tasks-ui.tasks.user-options', ['context' => $context, 'task' => $task]) : '' }}"
     data-failed="{{ __('sample-tasks-ui::tasks.account_options_failed') }}">
    <label for="{{ $accountSearchId }}">{{ $label }}</label>
    <select id="{{ $accountSearchId }}" name="{{ $name }}" class="block w-full rounded border border-slate-400 px-3 py-2">
        <option value="">{{ __($context === 'create' ? 'sample-tasks-ui::tasks.default_self' : ($context === 'assignment' ? 'sample-tasks-ui::tasks.unassigned' : 'sample-tasks-ui::tasks.select_account')) }}</option>
        @if ($selected !== null && $selected !== '')
            <option value="{{ $selected }}" selected>{{ $selectedLabel ?? __('sample-tasks-ui::tasks.account_reference', ['id' => $selected]) }}</option>
        @endif
    </select>
    @if ($searchable)
        <input type="search" maxlength="100" data-account-search hidden class="mt-2 w-full rounded border border-slate-400 px-3 py-2"
               aria-label="{{ __('sample-tasks-ui::tasks.account_search') }}" placeholder="{{ __('sample-tasks-ui::tasks.account_search') }}">
        <button type="button" data-account-more hidden class="mt-1 text-sm underline">{{ __('sample-tasks-ui::tasks.account_next') }}</button>
        <span role="status" data-account-status></span>
        @once
            @push('scripts')
                @include('sample-tasks-ui::components.account-search-script')
            @endpush
        @endonce
    @endif
</div>
