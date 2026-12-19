<?php

declare(strict_types=1);

namespace VnrLabs\Beehive\SampleTasksUi;

final readonly class TaskListingColumn
{
    /** @param array<int, bool|float|int|string|null> $values Informational values keyed by authorized page IDs. */
    public function __construct(
        public string $key,
        public string $label,
        public string $view,
        public ?string $ability = null,
        public array $values = [],
        public ?string $namespace = null,
        public ?string $field = null,
        public bool $sortable = false,
    ) {}
}
