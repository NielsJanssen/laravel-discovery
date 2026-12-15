<?php

declare(strict_types=1);

namespace NielsJanssen\Laravel\Validation;

use Illuminate\Contracts\Validation\ImplicitRule;
use Illuminate\Contracts\Validation\InvokableRule;
use Illuminate\Contracts\Validation\ValidationRule as ValidationRuleContract;
use Illuminate\Validation\ConditionalRules;
use Illuminate\Validation\Rules\RequiredIf;
use Illuminate\Validation\Rules\RequiredUnless;
use Illuminate\Validation\ValidationRuleParser;
use ReflectionProperty;

/**
 * Whether a list of resolved Laravel rules can refuse an absent key, which an inferred `sometimes`
 * would stop it from doing.
 */
final class PresenceRules
{
    // The implicit rules that fail an absent key. `filled` and `missing*` pass one, so an inferred
    // `sometimes` next to them changes nothing.
    private const array NAMES = [
        'Accepted',
        'AcceptedIf',
        'Declined',
        'DeclinedIf',
        'Required',
        'RequiredIf',
        'RequiredIfAccepted',
        'RequiredIfDeclined',
        'RequiredUnless',
        'RequiredWith',
        'RequiredWithAll',
        'RequiredWithout',
        'RequiredWithoutAll',
        'Present',
        'PresentIf',
        'PresentUnless',
        'PresentWith',
        'PresentWithAll',
    ];

    /**
     * @param  array<array-key, mixed>  $rules
     */
    public static function contain(array $rules): bool
    {
        return array_any($rules, self::isPresenceRule(...));
    }

    private static function isPresenceRule(mixed $rule): bool
    {
        // Their condition is left to Laravel: one that does not hold renders as an empty rule,
        // which lets an absent key through without `sometimes` as well.
        if ($rule instanceof RequiredIf || $rule instanceof RequiredUnless || $rule instanceof ImplicitRule) {
            return true;
        }

        // Laravel only wraps such a rule as implicit when it parses it, so here it is still the raw object.
        if (($rule instanceof ValidationRuleContract || $rule instanceof InvokableRule) && property_exists($rule, 'implicit')) {
            return (bool) $rule->implicit;
        }

        if ($rule instanceof ConditionalRules) {
            return self::contain(self::branchOf($rule, 'rules')) || self::contain(self::branchOf($rule, 'defaultRules'));
        }

        if (is_string($rule) && str_contains($rule, '|')) {
            return self::contain(explode('|', $rule));
        }

        if (! is_string($rule) && ! (is_array($rule) && is_string($rule[0] ?? null))) {
            return false;
        }

        return in_array(ValidationRuleParser::parse($rule)[0], self::NAMES, true);
    }

    /**
     * @return array<array-key, mixed>
     */
    private static function branchOf(ConditionalRules $rule, string $branch): array
    {
        // Read directly: rules() and defaultRules() would call a closure branch, which Laravel calls
        // again with the validator's data. A closure branch stays unknown.
        $rules = new ReflectionProperty(ConditionalRules::class, $branch)->getValue($rule);

        return match (true) {
            is_string($rules) => explode('|', $rules),
            is_array($rules) => $rules,
            default => [],
        };
    }
}
