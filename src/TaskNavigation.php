<?php

declare(strict_types=1);

namespace VnrLabs\Beehive\SampleTasksUi;

use VnrLabs\Beehive\SampleTasks\TaskPermissions;
use VnrLabs\Beehive\UiShell\Navigation\NavigationContributor;
use VnrLabs\Beehive\UiShell\Navigation\NavigationItem;

final class TaskNavigation implements NavigationContributor
{
    public function items(): iterable
    {
        if (config('ui-shell.admin.enabled') && config('sample-tasks-ui.navigation.enabled') === true) {
            yield new NavigationItem('sample-tasks-ui.tasks', 'vnrlabs/sample-tasks-ui', 'admin', 'workspace',
                'sample-tasks-ui::tasks.tasks', route: 'sample-tasks-ui.tasks.index', ability: TaskPermissions::READ);
        }
    }
}
