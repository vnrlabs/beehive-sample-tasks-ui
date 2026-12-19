<?php

declare(strict_types=1);

namespace VnrLabs\Beehive\SampleTasksUi;

use Illuminate\Foundation\Http\FormRequest;

final class DeleteTaskRequest extends FormRequest
{
    public function rules(): array
    {
        return ['confirmed' => ['accepted']];
    }
}
