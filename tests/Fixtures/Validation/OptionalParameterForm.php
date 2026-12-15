<?php

declare(strict_types=1);

namespace Tests\Fixtures\Validation;

use NielsJanssen\Laravel\Validation\Rule\Min;
use NielsJanssen\Laravel\Validation\Rule\Nullable;
use NielsJanssen\Laravel\Validation\Rule\Required;
use NielsJanssen\Laravel\Validation\Rule\RequiredIf;
use NielsJanssen\Laravel\Validation\Rule\Sometimes;
use NielsJanssen\Laravel\Validation\ValidationContext;

final class OptionalParameterForm
{
    public function nullable(#[Required] ?string $token): void {}

    public function nullableDefaulted(#[Required] ?string $token = null): void {}

    public function defaulted(#[Required] string $token = 'abc'): void {}

    public function plain(#[Required] string $token): void {}

    public function nullableWithoutPresence(#[Min(2)] ?string $token): void {}

    public function nullableDefaultedWithoutPresence(#[Min(2)] ?string $token = null): void {}

    public function defaultedWithoutPresence(#[Min(2)] string $token = 'abc'): void {}

    public function plainWithoutPresence(#[Min(2)] string $token): void {}

    public function explicitSometimes(#[Sometimes, Required] ?string $token): void {}

    public function explicitSometimesDefaulted(#[Sometimes, Required] ?string $token = null): void {}

    public function explicitSometimesWithoutPresence(#[Sometimes, Min(2)] ?string $token): void {}

    public function configured(#[ConfiguredRules] ?string $token, #[Nullable] ?string $other = null): void {}

    public function requiredIfClosure(
        #[RequiredIf(static function (ValidationContext $context): bool {
            return config('testing.required') === true;
        })]
        ?string $token,
    ): void {}
}
