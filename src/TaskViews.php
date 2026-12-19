<?php

declare(strict_types=1);

namespace VnrLabs\Beehive\SampleTasksUi;

use Illuminate\Contracts\View\View;
use Illuminate\View\Factory;
use InvalidArgumentException;

final class TaskViews
{
    public static function render(string $screen, array $data): View
    {
        $view = config('sample-tasks-ui.views.'.$screen);
        $factory = app(Factory::class);
        try {
            $valid = is_string($view) && $factory->exists($view) && str_ends_with($factory->getFinder()->find($view), '.blade.php');
        } catch (InvalidArgumentException) {
            $valid = false;
        }
        $fallback = 'sample-tasks-ui::tasks.'.($screen === 'list' ? 'index' : $screen);

        return $factory->make($valid ? $view : $fallback, $data);
    }
}
