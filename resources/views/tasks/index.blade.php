@extends('ui-shell::layouts.admin')

@section('content')
    <div class="space-y-5">
        <h1 class="text-2xl font-semibold">{{ __('sample-tasks-ui::tasks.tasks') }}</h1>
        @if ($canCreate)
            <a class="inline-block rounded bg-slate-900 px-4 py-2 text-white" href="{{ route('sample-tasks-ui.tasks.create') }}">{{ __('sample-tasks-ui::tasks.create') }}</a>
        @endif
        @if (session('sample-tasks-ui.status'))
            <p role="status">{{ session('sample-tasks-ui.status') }}</p>
        @endif
        @if ($errors->any())
            <ul role="alert" class="rounded bg-red-50 p-3 text-red-900">
                @foreach ($errors->all() as $error) <li>{{ $error }}</li> @endforeach
            </ul>
        @endif
        @include('sample-tasks-ui::tasks.filters')
        @if ($tasks->isEmpty())
            <p>{{ __('sample-tasks-ui::tasks.empty') }}</p>
        @else
            <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-200 bg-slate-50">
                        <tr>
                            @foreach ($columns as $column)
                                <th scope="col" class="px-4 py-3">{{ __('sample-tasks-ui::tasks.'.$column) }}</th>
                            @endforeach
                            @foreach ($contributions as $contribution)
                                <th scope="col" class="px-4 py-3">
                                    @if ($contribution->sortable)
                                        <a class="underline" href="{{ route('sample-tasks-ui.tasks.index', array_replace($values, [
                                            'sort' => $contribution->key,
                                            'direction' => $filters->sort === $contribution->key && $filters->direction === 'asc' ? 'desc' : 'asc',
                                        ])) }}">{{ __($contribution->label) }}</a>
                                    @else
                                        {{ __($contribution->label) }}
                                    @endif
                                </th>
                            @endforeach
                            <th scope="col" class="px-4 py-3">{{ __('sample-tasks-ui::tasks.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($tasks as $task)
                            <tr>
                                @foreach ($columns as $column)
                                    <td class="px-4 py-3">@include('sample-tasks-ui::tasks.cell')</td>
                                @endforeach
                                @foreach ($contributions as $contribution)
                                    <td class="px-4 py-3">
                                        @php($value = \VnrLabs\Beehive\SampleTasksUi\ListingColumns::value($contribution, $task))
                                        @if ($value === null)
                                            {{ __('sample-tasks-ui::tasks.not_set') }}
                                        @else
                                            @include($contribution->view, ['value' => $value, 'taskId' => $task->id])
                                        @endif
                                    </td>
                                @endforeach
                                <td class="px-4 py-3"><x-sample-tasks-ui::task-actions :task="$task" :actions="$actions[$task->id] ?? []" :account-search="$accountSearch" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
        {{ $tasks->links() }}
    </div>
@endsection
