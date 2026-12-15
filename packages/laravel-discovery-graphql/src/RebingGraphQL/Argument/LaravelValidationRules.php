<?php

declare(strict_types=1);

namespace NielsJanssen\Laravel\Discovery\RebingGraphQL\Argument;

use NielsJanssen\Laravel\Discovery\RebingGraphQL\DiscoveredAction;
use NielsJanssen\Laravel\Validation\CompiledRules;
use NielsJanssen\Laravel\Validation\PresenceRules;
use NielsJanssen\Laravel\Validation\RuleCompiler;

/**
 * Bridges nielsjanssen/laravel-validation into the argument-rules hook, so validation attributes
 * work on action parameters:
 *
 *     #[Query(type: 'Book', list: true)]
 *     public function books(#[Min(2), Max(255)] ?string $title = null): array {}
 *
 * Registered only when that package is installed; it is a suggestion, not a requirement. Swap it for
 * an adapter over any other library by tagging your own RuleProvider implementation.
 */
final class LaravelValidationRules implements InputRuleProvider, RuleProvider
{
    public function __construct(
        private readonly RuleCompiler $compiler,
    ) {}

    public function rulesFor(DiscoveredAction $action, array $args): ArgumentRules
    {
        $rules = [];
        $messages = [];
        $inferredSometimes = [];

        // The action's own parameters, whose plan is keyed by parameter name. The `Class::method`
        // string is the name a cached plan is stored under, so no reflection is needed per request.
        $compiled = $this->compiler->forValues($action->class . '::' . $action->method, $action->toParameters($args));
        $this->collect($compiled, $action, $rules, $messages);

        foreach ($compiled->inferredSometimes as $path) {
            $inferredSometimes[] = $action->toArgPath($path);
        }

        // Hydrated value objects: their properties are named after the flat args that feed them
        // (Pagination's $page/$limit against #[Paginated]'s page/limit args), so their rules key
        // straight onto those arg names with no prefix.
        foreach ($action->parameters->argCompositions as $valueObjectClass) {
            $this->collect($this->compiler->forValues($valueObjectClass, $args), $action, $rules, $messages);
        }

        return new ArgumentRules($rules, $messages, $inferredSometimes === [] ? null : static fn(array $merged, array $own): array => self::yieldSometimes($merged, $own, $inferredSometimes));
    }

    public function rulesForInput(string $class, array $values): ArgumentRules
    {
        $compiled = $this->compiler->forValues($class, $values);
        $rules = [];
        $nested = [];

        foreach ($compiled->rules as $path => $pathRules) {
            if (str_contains($path, '.')) {
                $nested[] = $path;
            } else {
                $rules[$path] = array_values($pathRules);
            }
        }

        $messages = array_filter(
            $compiled->messages,
            static fn(string $key): bool => ! array_any($nested, static fn(string $path): bool => $key === $path || str_starts_with($key, "$path.")),
            ARRAY_FILTER_USE_KEY,
        );

        return new ArgumentRules($rules, $messages);
    }

    /**
     * The compiler kept these `sometimes` because the parameter's own attributes require no presence, but
     * an #[Arg(rules:)] on it may, and Laravel would skip that rule for an absent key.
     *
     * @param  array<string, mixed>  $merged
     * @param  array<string, mixed>  $own
     * @param  list<string>  $inferredSometimes
     * @return array<string, mixed>
     */
    private static function yieldSometimes(array $merged, array $own, array $inferredSometimes): array
    {
        foreach ($inferredSometimes as $path) {
            $ownRules = ArgumentRules::normalise($own[$path] ?? []);

            if (in_array('sometimes', $ownRules, true) || ! PresenceRules::contain($ownRules)) {
                continue;
            }

            $pathRules = ArgumentRules::normalise($merged[$path] ?? []);
            $at = array_search('sometimes', $pathRules, true);

            if ($at !== false) {
                array_splice($pathRules, $at, 1);
                $merged[$path] = $pathRules;
            }
        }

        return $merged;
    }

    /**
     * @param  array<string, list<mixed>>  $rules
     * @param  array<string, string>  $messages
     */
    private function collect(CompiledRules $compiled, DiscoveredAction $action, array &$rules, array &$messages): void
    {
        foreach ($compiled->rules as $path => $pathRules) {
            $argPath = $action->toArgPath($path);

            $rules[$argPath] = [...$rules[$argPath] ?? [], ...$pathRules];
        }

        foreach ($compiled->messages as $path => $message) {
            // Message keys are `path.rule`, so the rule suffix has to survive the translation.
            $messages[$action->toArgPath($path)] = $message;
        }
    }
}
