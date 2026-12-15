<?php

declare(strict_types=1);

namespace Tests\Fixtures\Validation;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

final class ImplicitInvokableTokenRule implements ValidationRule
{
    public function __construct(
        public bool $implicit = true,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null) {
            $fail('The token is missing.');
        }
    }
}
