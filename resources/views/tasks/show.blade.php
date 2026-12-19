@extends('ui-shell::layouts.admin')

@section('content')
    @php($detailArguments = ['taskId' => (string) $task->id])
    <x-ui-shell::ui-slot name="sample-tasks-ui.task.details.before" :arguments="$detailArguments" />
    @if (session('sample-tasks-ui.status'))
        <p role="status" class="mb-3">{{ session('sample-tasks-ui.status') }}</p>
    @endif
    @if ($errors->any())
        <ul role="alert" class="mb-3 rounded bg-red-50 p-3 text-red-900">
            @foreach ($errors->all() as $error) <li>{{ $error }}</li> @endforeach
        </ul>
    @endif
    <a class="text-sm underline" href="{{ route('sample-tasks-ui.tasks.index') }}">{{ __('sample-tasks-ui::tasks.back_to_tasks') }}</a>
    <div class="mt-2 flex flex-wrap items-start justify-between gap-3">
        <h1 class="text-2xl font-semibold">{{ $task->title }}</h1>
        @section('task_detail_actions')
            <x-sample-tasks-ui::task-actions :task="$task" :actions="$actions" :account-search="$accountSearch" />
            <x-ui-shell::ui-slot name="sample-tasks-ui.task.details.actions" :arguments="$detailArguments" />
        @show
    </div>
    @if ($task->description !== null)
        <p class="my-4 whitespace-pre-wrap break-words">{{ $task->description }}</p>
    @endif
    <dl class="my-5 grid gap-4 rounded-lg border border-slate-200 bg-white p-4 sm:grid-cols-2 lg:grid-cols-3">
        @foreach (['id','status','priority','owner','assignee','due_date','created_at','updated_at','completed_at'] as $column)
            <div>
                <dt class="text-sm font-medium">{{ __('sample-tasks-ui::tasks.'.$column) }}</dt>
                <dd>@include('sample-tasks-ui::tasks.cell')</dd>
            </div>
        @endforeach
    </dl>
    <x-ui-shell::ui-slot name="sample-tasks-ui.task.details.after" :arguments="$detailArguments" />
@endsection
