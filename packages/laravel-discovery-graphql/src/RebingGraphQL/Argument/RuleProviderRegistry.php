<?php

declare(strict_types=1);

namespace NielsJanssen\Laravel\Discovery\RebingGraphQL\Argument;

use NielsJanssen\Laravel\Discovery\RebingGraphQL\DiscoveredAction;

/**
 * The registered RuleProvider implementations, merged into one rule set per action.
 */
final class RuleProviderRegistry
{
    public function __construct(
        /** @var iterable<RuleProvider> lazy, since Container::tagged() returns a generator */
        private readonly iterable $providers = [],
    ) {}

    /**
     * Every provider contributes; rules for the same arg accumulate rather than overwrite, so
     * several libraries can validate the same field.
     *
     * @param  array<string, mixed>  $args
     */
    public function rulesFor(DiscoveredAction $action, array $args): ArgumentRules
    {
        $rules = [];
        $messages = [];
        $settles = [];

        foreach ($this->providers as $provider) {
            $set = $provider->rulesFor($action, $args);

            $rules = $set->appendTo($rules);

            $messages = [...$messages, ...$set->messages];

            if ($set->settle !== null) {
                $settles[] = $set->settle;
            }
        }

        foreach ($action->parameters->flattenedInputs as $flattened) {
            $set = $this->rulesForInput($flattened->type->class, $flattened->toProperties($args));

            $rules = $set->appendTo(
                $rules,
                static fn(string $property): ?string => $flattened->skipsRulesOf($property, $args) ? null : $flattened->toArgPath($property),
            );

            foreach ($set->messages as $key => $message) {
                $messages[$flattened->toArgPath($key)] = $message;
            }
        }

        return new ArgumentRules($rules, $messages, $settles === [] ? null : static function (array $merged, array $own) use ($settles): array {
            foreach ($settles as $settle) {
                $merged = $settle($merged, $own);
            }

            return $merged;
        });
    }

    /**
     * The rules and messages every InputRuleProvider contributes for one input object, accumulated per property.
     *
     * @param  class-string  $class
     * @param  array<string, mixed>  $values  keyed by property name
     */
    public function rulesForInput(string $class, array $values): ArgumentRules
    {
        $rules = [];
        $messages = [];

        foreach ($this->providers as $provider) {
            if (! $provider instanceof InputRuleProvider) {
                continue;
            }

            $set = $provider->rulesForInput($class, $values);

            $rules = $set->appendTo($rules);

            $messages = [...$messages, ...$set->messages];
        }

        return new ArgumentRules($rules, $messages);
    }
}
