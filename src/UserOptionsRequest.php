<?php

declare(strict_types=1);

namespace VnrLabs\Beehive\SampleTasksUi;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UserOptionsRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'context' => ['required', Rule::in(['create', 'assignment', 'listing'])],
            'task' => ['required_if:context,assignment', 'prohibited_unless:context,assignment', 'integer', 'min:1'],
            'q' => ['nullable', 'string', 'max:100'],
            'page' => ['sometimes', 'integer', 'min:1', 'max:1000'],
        ];
    }
}
