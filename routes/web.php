<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use VnrLabs\Beehive\SampleTasksUi\BrowserRoutes;
use VnrLabs\Beehive\SampleTasksUi\TaskController;

Route::middleware(BrowserRoutes::middleware())->prefix(config('sample-tasks-ui.route_prefix'))->name('sample-tasks-ui.tasks.')
    ->group(static function (): void {
        Route::get('/', [TaskController::class, 'index'])->name('index');
        Route::get('create', [TaskController::class, 'create'])->name('create');
        Route::post('/', [TaskController::class, 'store'])->name('store');
        Route::get('user-options', [TaskController::class, 'userOptions'])->name('user-options');
        Route::get('{task}/edit', [TaskController::class, 'edit'])->whereNumber('task')->name('edit');
        Route::patch('{task}/assignment', [TaskController::class, 'assignment'])->whereNumber('task')->name('assignment');
        Route::patch('{task}/status', [TaskController::class, 'status'])->whereNumber('task')->name('status');
        Route::get('{task}', [TaskController::class, 'show'])->whereNumber('task')->name('show');
        Route::patch('{task}', [TaskController::class, 'update'])->whereNumber('task')->name('update');
        Route::delete('{task}', [TaskController::class, 'destroy'])->whereNumber('task')->name('destroy');
    });
