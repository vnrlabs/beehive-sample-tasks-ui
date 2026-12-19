@extends('ui-shell::layouts.admin')

@section('content')
    <h1 class="mb-4 text-2xl font-semibold">{{ __('sample-tasks-ui::tasks.edit') }}</h1>
    <x-sample-tasks-ui::task-form :action="route('sample-tasks-ui.tasks.update', ['task' => $task->id])" :task="$task" />
@endsection
