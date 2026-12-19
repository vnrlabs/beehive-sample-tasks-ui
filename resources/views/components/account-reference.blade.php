@props(['identifier', 'name' => null])
{{ $identifier === null ? __('sample-tasks-ui::tasks.unassigned') : ($name ?? __('sample-tasks-ui::tasks.account_reference', ['id' => $identifier])) }}
