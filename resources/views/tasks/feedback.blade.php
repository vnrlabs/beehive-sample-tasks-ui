@extends('ui-shell::layouts.admin')

@section('content')
    <h1 class="text-2xl font-semibold">{{ __('sample-tasks-ui::tasks.tasks') }}</h1>
    <p class="mt-4" role="status">{{ $message }}</p>
@endsection
