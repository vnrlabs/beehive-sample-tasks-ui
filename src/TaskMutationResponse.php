<?php

declare(strict_types=1);

namespace VnrLabs\Beehive\SampleTasksUi;

use Closure;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use LogicException;
use VnrLabs\Beehive\PlatformFoundation\Translation\FoundationMessages;
use VnrLabs\Beehive\SampleTasks\TaskPermissions;
use VnrLabs\Beehive\SampleTasks\TaskService;

final readonly class TaskMutationResponse
{
    public function __construct(private TaskService $tasks, private Gate $gate, private FoundationMessages $messages) {}

    public function run(Closure $operation, string $result, Closure|array $old = [], bool $show = true): RedirectResponse|Response
    {
        try {
            $saved = $operation();
        } catch (AuthorizationException) {
            return response()->view('sample-tasks-ui::tasks.feedback', ['message' => $this->messages->render(FoundationMessages::PREFIX.'forbidden')], 403);
        } catch (ModelNotFoundException) {
            return response()->view('sample-tasks-ui::tasks.feedback', ['message' => $this->messages->render(FoundationMessages::PREFIX.'not_found')], 404);
        } catch (ValidationException $failure) {
            return back()->withErrors($failure->errors())->withInput($old instanceof Closure ? $old() : $old);
        } catch (DomainException|InvalidArgumentException $failure) {
            $key = $failure->getMessage();
            $message = str_starts_with($key, 'sample-tasks::tasks.') ? $this->messages->render($key) : $this->messages->render(FoundationMessages::PREFIX.'validation');

            return back()->withErrors(['task' => $message])->withInput($old instanceof Closure ? $old() : $old);
        } catch (LogicException $failure) {
            if ($failure->getMessage() !== 'sample-tasks::tasks.unhandled_extensions') {
                throw $failure;
            }

            return back()->withErrors(['extensions' => $this->messages->render($failure->getMessage())])
                ->withInput($old instanceof Closure ? $old() : $old);
        }

        $message = __('sample-tasks-ui::tasks.'.$result);
        if ($show && $this->gate->allows(TaskPermissions::READ)) {
            try {
                $this->tasks->get($saved->id);

                return redirect()->route('sample-tasks-ui.tasks.show', ['task' => $saved->id])->with('sample-tasks-ui.status', $message);
            } catch (AuthorizationException|ModelNotFoundException) {
                // A committed mutation may remove the caller's resource access.
            }
        }
        if ($this->gate->allows(TaskPermissions::READ)) {
            return redirect()->route('sample-tasks-ui.tasks.index')->with('sample-tasks-ui.status', $message);
        }

        return response()->view('sample-tasks-ui::tasks.feedback', ['message' => $message]);
    }
}
