<?php

declare(strict_types=1);

namespace VnrLabs\Beehive\SampleTasksUi;

use InvalidArgumentException;

final class BrowserRoutes
{
    public static function middleware(): array
    {
        $extra = config('sample-tasks-ui.middleware');
        if (! is_array($extra) || ! array_is_list($extra)
            || array_filter($extra, static fn (mixed $name): bool => ! is_string($name) || trim($name) === '') !== []) {
            throw new InvalidArgumentException('sample-tasks-ui::tasks.invalid_middleware');
        }

        return array_values(array_unique(['web', 'auth', ...$extra]));
    }
}
