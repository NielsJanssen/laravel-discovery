<?php

declare(strict_types=1);

namespace Workbench\App\GraphQL\Queries;

use NielsJanssen\Laravel\Discovery\RebingGraphQL\Arg;
use NielsJanssen\Laravel\Discovery\RebingGraphQL\Query;
use NielsJanssen\Laravel\Validation\Rule\Each;
use NielsJanssen\Laravel\Validation\Rule\Min;
use NielsJanssen\Laravel\Validation\Rule\Rule;
use NielsJanssen\Laravel\Validation\Rule\Sometimes;

class AttributeValidatedQuery
{
    #[Query(name: 'attributeHello')]
    public function hello(
        #[Min(3)]
        string $name,
    ): string {
        return "hi, {$name}";
    }

    #[Query(name: 'bothRulesHello')]
    public function both(
        #[Arg(rules: ['starts_with:N'])]
        #[Min(3)]
        string $name,
    ): string {
        return "hi, {$name}";
    }

    #[Query(name: 'renamedHello')]
    public function renamed(
        #[Arg('nickname')]
        #[Min(3)]
        string $name,
    ): string {
        return "hi, {$name}";
    }

    #[Query(name: 'messageHello')]
    public function message(
        #[Rule('min:5', message: 'Far too short, that.')]
        string $name,
    ): string {
        return "hi, {$name}";
    }

    #[Query(name: 'optionalHello')]
    public function optional(
        #[Min(3)]
        ?string $name = null,
    ): string {
        return 'hi, ' . ($name ?? 'nobody');
    }

    #[Query(name: 'argRequiredHello')]
    public function argRequired(
        #[Arg(rules: ['required'])]
        #[Min(3)]
        ?string $name = null,
    ): string {
        return 'hi, ' . ($name ?? 'nobody');
    }

    #[Query(name: 'argConfiguredHello')]
    public function argConfigured(
        #[Arg(rules: static function (): array {
            return config('testing.arg_rules', []);
        })]
        #[Min(3)]
        ?string $name = null,
    ): string {
        return 'hi, ' . ($name ?? 'nobody');
    }

    #[Query(name: 'argSometimesHello')]
    public function argSometimes(
        #[Arg(rules: ['sometimes', 'required'])]
        #[Min(3)]
        ?string $name = null,
    ): string {
        return 'hi, ' . ($name ?? 'nobody');
    }

    #[Query(name: 'explicitSometimesArgHello')]
    public function explicitSometimesArg(
        #[Arg(rules: ['required'])]
        #[Sometimes, Min(3)]
        ?string $name = null,
    ): string {
        return 'hi, ' . ($name ?? 'nobody');
    }

    #[Query(name: 'notifyAll', type: 'String', list: true)]
    public function notify(
        #[Arg('recipients', type: '[String!]')]
        #[Each('email')]
        array $notify = [],
    ): array {
        return $notify;
    }
}
