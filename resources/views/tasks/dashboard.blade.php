<section aria-labelledby="task-overview" class="rounded-xl border border-slate-200 bg-white p-4">
    <h2 id="task-overview" class="mb-4 text-lg font-semibold">{{ __('sample-tasks-ui::tasks.overview') }}</h2>
    <dl class="grid gap-4 sm:grid-cols-3 lg:grid-cols-6">
        @foreach ([
            'all' => [$summary->total, []],
            'open' => [$summary->open, ['status' => ['open']]],
            'in_progress' => [$summary->inProgress, ['status' => ['in_progress']]],
            'completed' => [$summary->completed, ['status' => ['completed']]],
            'not_applicable' => [$summary->notApplicable, ['status' => ['not_applicable']]],
            'overdue' => [$summary->overdue, ['quick' => 'overdue']],
        ] as $label => [$count, $filters])
            <div>
                <dt class="text-sm">{{ __('sample-tasks-ui::tasks.'.$label) }}</dt>
                <dd><a class="text-lg font-semibold underline" href="{{ route('sample-tasks-ui.tasks.index', $filters) }}"
                       aria-label="{{ __('sample-tasks-ui::tasks.summary_link', ['count' => $count, 'label' => __('sample-tasks-ui::tasks.'.$label)]) }}">{{ $count }}</a></dd>
            </div>
        @endforeach
    </dl>
</section>
