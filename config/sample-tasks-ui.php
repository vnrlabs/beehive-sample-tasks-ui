<?php

declare(strict_types=1);

return [
    'route_prefix' => 'tasks',
    'middleware' => [],
    'listing' => [
        'per_page' => 25,
        'page_sizes' => [25, 50, 100],
        'columns' => [
            'title' => true, 'status' => true, 'priority' => true, 'owner' => true, 'assignee' => true, 'due_date' => true,
            'id' => false, 'description' => false, 'created_at' => false, 'updated_at' => false, 'completed_at' => false,
        ],
    ],
    'views' => [
        'list' => 'sample-tasks-ui::tasks.index',
        'create' => 'sample-tasks-ui::tasks.create',
        'edit' => 'sample-tasks-ui::tasks.edit',
        'show' => 'sample-tasks-ui::tasks.show',
    ],
    'navigation' => ['enabled' => true],
    'dashboard' => ['enabled' => true],
];
