<?php

declare(strict_types=1);

namespace VnrLabs\Beehive\SampleTasksUi;

use Illuminate\Support\ServiceProvider;
use VnrLabs\Beehive\UiShell\Navigation\NavigationContributor;

final class SampleTasksUiServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->tag(TaskNavigation::class, NavigationContributor::class);
        $this->app->tag(TaskDashboard::class, 'hook.filter:ui-shell.admin.dashboard.sections');
        $this->replaceConfigRecursivelyFrom(__DIR__.'/../config/sample-tasks-ui.php', 'sample-tasks-ui');
    }

    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'sample-tasks-ui');
        $this->loadTranslationsFrom(__DIR__.'/../resources/lang', 'sample-tasks-ui');
        $this->publishes([__DIR__.'/../config/sample-tasks-ui.php' => config_path('sample-tasks-ui.php')], 'sample-tasks-ui-config');
    }
}
