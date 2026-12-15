<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator as LaravelValidator;
use NielsJanssen\Laravel\Validation\RuleCompiler;
use NielsJanssen\Laravel\Validation\RuleFinder;
use Tests\Fixtures\Validation\ImplicitInvokableTokenRule;
use Tests\Fixtures\Validation\ImplicitTokenRule;
use Tests\Fixtures\Validation\OptionalParameterForm;

function optionalParameterRules(string $method, array $arguments = []): array
{
    return app(RuleCompiler::class)->forMethod(new OptionalParameterForm(), $method, $arguments)->rules;
}

function omittingTokenFails(string $method, array $arguments = []): bool
{
    return Validator::makeFromMethod(new OptionalParameterForm(), $method, $arguments)->fails();
}

// Laravel skips every rule of an absent key marked `sometimes`, so these are the rules that only hold
// if the inferred `sometimes` gives way to them.
$presenceRules = [
    'Accepted', 'AcceptedIf', 'Declined', 'DeclinedIf', 'Required', 'RequiredIf', 'RequiredIfAccepted', 'RequiredIfDeclined', 'RequiredUnless', 'RequiredWith',
    'RequiredWithAll', 'RequiredWithout', 'RequiredWithoutAll', 'Present', 'PresentIf', 'PresentUnless',
    'PresentWith', 'PresentWithAll',
];

// Implicit rules that pass an absent key anyway.
$otherImplicitRules = ['Filled', 'Missing', 'MissingIf', 'MissingUnless', 'MissingWith', 'MissingWithAll'];

describe('a presence rule on an optional parameter', function () {
    it('refuses an omitted key', function (string $method) {
        expect(omittingTokenFails($method))->toBeTrue();
    })->with(['nullable', 'nullableDefaulted', 'defaulted', 'plain']);

    it('still refuses an explicit null', function (string $method) {
        expect(omittingTokenFails($method, ['token' => null]))->toBeTrue();
    })->with(['nullable', 'nullableDefaulted', 'plain']);

    it('passes a given value', function (string $method) {
        expect(omittingTokenFails($method, ['token' => 'abc']))->toBeFalse();
    })->with(['nullable', 'nullableDefaulted', 'defaulted', 'plain']);

    it('drops the inferred sometimes', function () {
        expect(optionalParameterRules('nullable')['token'])->toBe(['nullable', 'string', 'required']);
        expect(optionalParameterRules('nullableDefaulted')['token'])->toBe(['nullable', 'string', 'required']);
        expect(optionalParameterRules('defaulted')['token'])->toBe(['string', 'required']);
        expect(optionalParameterRules('plain')['token'])->toBe(['string', 'required']);
    });
});

describe('an optional parameter without a presence rule', function () {
    it('keeps the inferred sometimes', function () {
        expect(optionalParameterRules('nullableWithoutPresence')['token'])->toBe(['sometimes', 'nullable', 'string', 'min:2']);
        expect(optionalParameterRules('nullableDefaultedWithoutPresence')['token'])->toBe(['sometimes', 'nullable', 'string', 'min:2']);
        expect(optionalParameterRules('defaultedWithoutPresence')['token'])->toBe(['sometimes', 'string', 'min:2']);
        expect(optionalParameterRules('plainWithoutPresence')['token'])->toBe(['string', 'min:2']);
    });

    it('lets an omitted key pass', function (string $method) {
        expect(omittingTokenFails($method))->toBeFalse();
    })->with(['nullableWithoutPresence', 'nullableDefaultedWithoutPresence', 'defaultedWithoutPresence']);
});

describe('an explicit #[Sometimes]', function () {
    it('survives next to #[Required]', function () {
        expect(optionalParameterRules('explicitSometimes')['token'])->toBe(['nullable', 'string', 'sometimes', 'required']);
        expect(optionalParameterRules('explicitSometimesDefaulted')['token'])->toBe(['nullable', 'string', 'sometimes', 'required']);
        expect(optionalParameterRules('explicitSometimesWithoutPresence')['token'])->toBe(['nullable', 'string', 'sometimes', 'min:2']);
    });

    it('lets an omitted key pass', function (string $method) {
        expect(omittingTokenFails($method))->toBeFalse();
    })->with(['explicitSometimes', 'explicitSometimesDefaulted']);
});

describe('rules resolved per call', function () use ($otherImplicitRules) {
    it('refuses an omitted key when they resolve to required', function () {
        config(['testing.rules' => ['required']]);

        expect(omittingTokenFails('configured'))->toBeTrue();
    });

    it('accepts an omitted key when they resolve to nullable', function () {
        config(['testing.rules' => ['nullable']]);

        expect(optionalParameterRules('configured')['token'])->toBe(['sometimes', 'nullable', 'string', 'nullable']);
        expect(omittingTokenFails('configured'))->toBeFalse();
    });

    it('refuses an omitted key for a closure #[RequiredIf] that holds', function () {
        config(['testing.required' => true]);

        expect(omittingTokenFails('requiredIfClosure'))->toBeTrue();
    });

    it('accepts an omitted key for a closure #[RequiredIf] that does not hold', function () {
        config(['testing.required' => false]);

        expect(omittingTokenFails('requiredIfClosure'))->toBeFalse();
    });

    it('refuses an omitted key for a presence rule', function (mixed $rule, ?string $other) {
        config(['testing.rules' => [$rule]]);

        expect(omittingTokenFails('configured', $other === null ? [] : ['other' => $other]))->toBeTrue();
    })->with([
        'required' => ['required', null],
        'required_if' => ['required_if:other,yes', 'yes'],
        'required_if_accepted' => ['required_if_accepted:other', 'yes'],
        'required_if_declined' => ['required_if_declined:other', 'no'],
        'required_unless' => ['required_unless:other,no', 'yes'],
        'required_with' => ['required_with:other', 'yes'],
        'required_with_all' => ['required_with_all:other', 'yes'],
        'required_without' => ['required_without:elsewhere', null],
        'required_without_all' => ['required_without_all:elsewhere', null],
        'present' => ['present', null],
        'present_if' => ['present_if:other,yes', 'yes'],
        'present_unless' => ['present_unless:other,no', 'yes'],
        'present_with' => ['present_with:other', 'yes'],
        'present_with_all' => ['present_with_all:other', 'yes'],
        'accepted' => ['accepted', null],
        'accepted_if' => ['accepted_if:other,yes', 'yes'],
        'declined' => ['declined', null],
        'declined_if' => ['declined_if:other,yes', 'yes'],
        'ImplicitRule object' => [new ImplicitTokenRule(), null],
        'invokable rule with $implicit' => [new ImplicitInvokableTokenRule(), null],
        'Rule::requiredIf(true)' => [Rule::requiredIf(true), null],
        'Rule::requiredIf(closure)' => [Rule::requiredIf(static fn(): bool => true), null],
        'Rule::requiredUnless(false)' => [Rule::requiredUnless(false), null],
        'Rule::when(true, string)' => [Rule::when(true, 'required|string'), null],
        'Rule::when(true, array)' => [Rule::when(true, ['required']), null],
        'Rule::when(false, default)' => [Rule::when(false, ['min:2'], ['required']), null],
    ]);

    it('accepts an omitted key for a conditional presence rule that does not apply', function (mixed $rule, ?string $other) {
        config(['testing.rules' => [$rule]]);

        expect(omittingTokenFails('configured', $other === null ? [] : ['other' => $other]))->toBeFalse();
    })->with([
        'required_if' => ['required_if:other,yes', 'no'],
        'required_with' => ['required_with:other', null],
        'present_with' => ['present_with:other', null],
        'accepted_if' => ['accepted_if:other,yes', 'no'],
        'declined_if' => ['declined_if:other,yes', 'no'],
        'Rule::requiredIf(false)' => [Rule::requiredIf(false), null],
        'Rule::requiredIf(closure)' => [Rule::requiredIf(static fn(): bool => false), null],
        'Rule::when(false)' => [Rule::when(false, ['required']), null],
    ]);

    it('keeps the inferred sometimes for a rule object that is not implicit', function () {
        $rule = new ImplicitInvokableTokenRule(implicit: false);
        config(['testing.rules' => [$rule]]);

        expect(optionalParameterRules('configured')['token'])->toBe(['sometimes', 'nullable', 'string', $rule]);
        expect(omittingTokenFails('configured'))->toBeFalse();
    });

    it('keeps the inferred sometimes for an implicit rule that passes an absent key', function (string $rule) {
        config(['testing.rules' => [$rule]]);

        expect(optionalParameterRules('configured')['token'])->toBe(['sometimes', 'nullable', 'string', $rule]);
        expect(omittingTokenFails('configured'))->toBeFalse();
    })->with(array_map(static fn(string $rule): string => Str::snake($rule) . ':other,yes', $otherImplicitRules));
});

it('sorts every implicit rule of the installed Laravel into presence or not', function () use ($presenceRules, $otherImplicitRules) {
    $implicitRules = new ReflectionProperty(LaravelValidator::class, 'implicitRules')->getDefaultValue();

    expect([...$presenceRules, ...$otherImplicitRules])->toEqualCanonicalizing($implicitRules);
});

it('keeps an inferred sometimes apart from a written one through the discovery cache', function () {
    $finder = app(RuleFinder::class);
    $cache = [];

    foreach (['nullable', 'explicitSometimes', 'nullableWithoutPresence'] as $method) {
        $set = unserialize(serialize($finder->find(OptionalParameterForm::class . '::' . $method)));
        $cache[$set->name] = $set;
    }

    $compiler = new RuleCompiler($finder->withCache($cache));
    $rules = static fn(string $method): array => $compiler->forMethod(new OptionalParameterForm(), $method, [])->rules['token'];

    expect($rules('nullable'))->toBe(['nullable', 'string', 'required']);
    expect($rules('explicitSometimes'))->toBe(['nullable', 'string', 'sometimes', 'required']);
    expect($rules('nullableWithoutPresence'))->toBe(['sometimes', 'nullable', 'string', 'min:2']);
});
