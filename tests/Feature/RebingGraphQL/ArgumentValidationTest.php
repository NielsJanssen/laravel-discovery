<?php

declare(strict_types=1);

namespace Tests\Feature\RebingGraphQL;

use NielsJanssen\Laravel\Discovery\RebingGraphQL\DiscoveredInputType;
use ReflectionProperty;
use Tests\Fixtures\RebingGraphQL\Inputs;
use Tests\Fixtures\RebingGraphQL\StatefulRuleActions;

/**
 * The shipped LaravelValidationRules adapter, driven end to end through real GraphQL requests.
 */
describe('validation attributes on action parameters', function () {
    it('applies validation attributes on an action parameter', function () {
        $this->postJson('/graphql', ['query' => '{ attributeHello(name: "ab") }'])
            ->assertOk()
            ->assertJsonPath('data.attributeHello', null)
            ->assertJsonPath('errors.0.extensions.validation.name.0', 'The name field must be at least 3 characters.');

        $this->postJson('/graphql', ['query' => '{ attributeHello(name: "Niels") }'])
            ->assertOk()
            ->assertJsonPath('data.attributeHello', 'hi, Niels');
    });

    it('merges #[Arg(rules:)] with validation attributes on the same parameter', function () {
        // Fails only the attribute rule.
        $this->postJson('/graphql', ['query' => '{ bothRulesHello(name: "Na") }'])
            ->assertOk()
            ->assertJsonPath('errors.0.extensions.validation.name.0', 'The name field must be at least 3 characters.');

        // Fails only the #[Arg(rules:)] rule — proof the parent's rules were not clobbered.
        $this->postJson('/graphql', ['query' => '{ bothRulesHello(name: "Bert") }'])
            ->assertOk()
            ->assertJsonPath('errors.0.extensions.validation.name.0', 'The name field must start with one of the following: N.');

        $this->postJson('/graphql', ['query' => '{ bothRulesHello(name: "Niels") }'])
            ->assertOk()
            ->assertJsonPath('data.bothRulesHello', 'hi, Niels');
    });

    it('infers sometimes for an optional parameter, so omitting it passes', function () {
        $this->postJson('/graphql', ['query' => '{ optionalHello }'])
            ->assertOk()
            ->assertJsonPath('data.optionalHello', 'hi, nobody');

        $this->postJson('/graphql', ['query' => '{ optionalHello(name: "ab") }'])
            ->assertOk()
            ->assertJsonPath('errors.0.extensions.validation.name.0', 'The name field must be at least 3 characters.');
    });
});

describe('#[Arg(rules:)] with a presence rule on an optional parameter', function () {
    it('refuses an omitted argument', function () {
        $this->postJson('/graphql', ['query' => '{ argRequiredHello }'])
            ->assertOk()
            ->assertJsonPath('errors.0.extensions.validation.name.0', 'The name field is required.');

        $this->postJson('/graphql', ['query' => '{ argRequiredHello(name: "Niels") }'])
            ->assertOk()
            ->assertJsonPath('data.argRequiredHello', 'hi, Niels');
    });

    it('refuses an omitted argument when a closure resolves to required', function () {
        config(['testing.arg_rules' => ['required']]);

        $this->postJson('/graphql', ['query' => '{ argConfiguredHello }'])
            ->assertOk()
            ->assertJsonPath('errors.0.extensions.validation.name.0', 'The name field is required.');
    });

    it('accepts an omitted argument when a closure resolves to nullable', function () {
        config(['testing.arg_rules' => ['nullable']]);

        $this->postJson('/graphql', ['query' => '{ argConfiguredHello }'])
            ->assertOk()
            ->assertJsonPath('data.argConfiguredHello', 'hi, nobody');
    });

    it('keeps a sometimes written in #[Arg(rules:)]', function () {
        $this->postJson('/graphql', ['query' => '{ argSometimesHello }'])
            ->assertOk()
            ->assertJsonPath('data.argSometimesHello', 'hi, nobody');
    });

    it('keeps an explicit #[Sometimes]', function () {
        $this->postJson('/graphql', ['query' => '{ explicitSometimesArgHello }'])
            ->assertOk()
            ->assertJsonPath('data.explicitSometimesArgHello', 'hi, nobody');
    });
});

describe('error keys under a renamed arg', function () {
    it('reports rules under the GraphQL arg name when #[Arg] renames the parameter', function () {
        $this->postJson('/graphql', ['query' => '{ renamedHello(nickname: "ab") }'])
            ->assertOk()
            ->assertJsonPath('errors.0.extensions.validation.nickname.0', 'The nickname field must be at least 3 characters.');
    });

    it('validates every element of a list arg at its own path', function () {
        $this->postJson('/graphql', [
            'query' => '{ notifyAll(recipients: ["a@example.com", "nope"]) }',
        ])
            ->assertOk()
            // Keyed per element, so the offending one is named. Asserted whole, since a dot inside a
            // key cannot be escaped in an assertJsonPath() expression.
            ->assertJsonPath('errors.0.extensions.validation', [
                'recipients.1' => ['The recipients.1 field must be a valid email address.'],
            ]);

        $this->postJson('/graphql', [
            'query' => '{ notifyAll(recipients: ["a@example.com"]) }',
        ])
            ->assertOk()
            ->assertJsonPath('data.notifyAll', ['a@example.com']);
    });

    it('keys #[Each] element errors under the arg name, never the PHP parameter name', function () {
        // notifyAll's parameter is $notify but the arg is `recipients`: every key of the payload,
        // element index included, has to be translated back to the arg the client actually sent.
        $response = $this->postJson('/graphql', [
            'query' => '{ notifyAll(recipients: ["nope", "also-nope"]) }',
        ])->assertOk();

        $validation = $response->json('errors.0.extensions.validation');

        expect($validation)->toHaveKey('recipients.0');

        expect($validation)->toHaveKey('recipients.1');

        expect(array_keys($validation))->not->toContain('notify.0');

        expect(array_keys($validation))->not->toContain('notify.1');
    });
});

describe('custom messages', function () {
    it('surfaces a custom message from #[Rule(message:)]', function () {
        $this->postJson('/graphql', ['query' => '{ messageHello(name: "ab") }'])
            ->assertOk()
            ->assertJsonPath('errors.0.extensions.validation.name.0', 'Far too short, that.');
    });
});

describe('rule objects in #[Arg] and #[Field] rules', function () {
    it('validates each call with its own data, whichever call comes first, and reads the #[Field] rules once', function (array $valid) {
        schemaSdl(StatefulRuleActions::class, Inputs\Registration::class);

        $forms = [
            'changePassword' => ['password', static fn(string $password, string $confirmation): string => "changePassword(password: \"$password\", confirmation: \"$confirmation\")"],
            'register' => ['registration.password', static fn(string $password, string $confirmation): string => "register(registration: { password: \"$password\", confirmation: \"$confirmation\" })"],
        ];

        foreach ($forms as $mutation => [$path, $call]) {
            foreach ($valid as $index => $passes) {
                $confirmation = $passes ? 'correct horse' : "other $index";
                $response = $this->postJson('/graphql', ['query' => 'mutation { ' . $call($passes ? 'correct horse' : 'short', $confirmation) . ' }'])->assertOk();

                expect($response->json('errors.0.extensions.validation'))->toBe($passes ? null : [$path => [
                    "The $path field must be at least 8 characters.",
                    "The $path does not match $confirmation.",
                ]])->and($response->json("data.$mutation"))->toBe($passes ? ($mutation === 'register' ? 'registered' : 'changed') : null);
            }
        }

        expect(new ReflectionProperty(DiscoveredInputType::class, 'declared')->getValue())->toHaveKey(Inputs\Registration::class . '::password');
    })->with([
        'valid first' => [[true, false, true, false]],
        'invalid first' => [[false, true, false, true]],
    ]);
});
