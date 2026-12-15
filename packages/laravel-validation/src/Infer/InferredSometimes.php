<?php

declare(strict_types=1);

namespace NielsJanssen\Laravel\Validation\Infer;

use NielsJanssen\Laravel\Validation\ValidationContext;
use NielsJanssen\Laravel\Validation\ValidationRule;

/**
 * An inferred `sometimes`, kept apart from a written #[Sometimes] so the RuleCompiler can let a
 * presence rule override it once the member's rules are resolved.
 *
 * @internal
 */
final class InferredSometimes implements ValidationRule
{
    public function rules(ValidationContext $context): array
    {
        return ['sometimes'];
    }
}
