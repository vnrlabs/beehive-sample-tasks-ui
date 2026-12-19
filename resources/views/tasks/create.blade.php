@extends('ui-shell::layouts.admin')

@section('content')
    <h1 class="mb-4 text-2xl font-semibold">{{ __('sample-tasks-ui::tasks.create') }}</h1>
    <x-sample-tasks-ui::task-form :action="route('sample-tasks-ui.tasks.store')" :actor="$actor" :account-search="$accountSearch" />
@endsection
