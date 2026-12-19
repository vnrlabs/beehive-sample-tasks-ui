<?php

declare(strict_types=1);

namespace VnrLabs\Beehive\SampleTasksUi;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

final class AccountKey
{
    public static function fromInput(?string $value, string $field): int|string|null
    {
        if ($value === null || $value === '') {
            return null;
        }
        $class = config('user-management.model');
        $account = is_string($class) && is_subclass_of($class, Model::class) ? new $class : null;
        if ($account?->getKeyType() === 'string'
            && mb_check_encoding($value, 'UTF-8') && ! str_contains($value, "\0")) {
            return $value;
        }
        if ($account?->getKeyType() === 'int') {
            $number = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($number !== false && (string) $number === $value) {
                return $number;
            }
        }

        throw ValidationException::withMessages([$field => __('sample-tasks-ui::tasks.invalid_account')]);
    }
}
