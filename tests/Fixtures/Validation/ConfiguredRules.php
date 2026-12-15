<?php

declare(strict_types=1);

namespace Tests\Fixtures\Validation;

use Attribute;
use NielsJanssen\Laravel\Validation\ValidationContext;
use NielsJanssen\Laravel\Validation\ValidationRule;

/** Resolves its rules per call, like a rule that depends on runtime configuration. */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER | Attribute::IS_REPEATABLE)]
final class ConfiguredRules implements ValidationRule
{
    public function rules(ValidationContext $context): array
    {
        return config('testing.rules', []);
    }
}
