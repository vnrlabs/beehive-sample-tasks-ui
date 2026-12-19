@extends('ui-shell::layouts.admin')

@section('content')
    <h1>{{ __('sample-tasks-ui::tasks.tasks') }}</h1>
    <p role="alert">{{ __('sample-tasks-ui::tasks.invalid_filters') }}</p>
    <a class="underline" href="{{ route('sample-tasks-ui.tasks.index') }}">{{ __('sample-tasks-ui::tasks.clear') }}</a>
@endsection
