<?php

declare(strict_types=1);

namespace Tests\Fixtures\Validation;

use Illuminate\Contracts\Validation\ImplicitRule;

final class ImplicitTokenRule implements ImplicitRule
{
    public function passes($attribute, $value): bool
    {
        return $value !== null;
    }

    public function message(): string
    {
        return 'The token is missing.';
    }
}
