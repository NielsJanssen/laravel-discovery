<?php

declare(strict_types=1);

namespace NielsJanssen\Laravel\Discovery\Command;

use Illuminate\Support\Str;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputDefinition;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Tempest\Reflection\MethodReflector;
use Tempest\Reflection\ParameterReflector;

readonly class CommandArgumentsDefinition
{
    public function __construct(
        /** @var array<string, InputArgument|InputOption> keyed by parameter name */
        private array $arguments = [],
    ) {}

    public static function from(MethodReflector $method): self
    {
        $arguments = [];

        foreach ($method->getParameters() as $parameter) {
            $argument = self::parseParameter($parameter);

            if ($argument !== null) {
                $arguments[$parameter->getName()] = $argument;
            }
        }

        return new self($arguments);
    }

    private static function parseParameter(ParameterReflector $parameter): InputArgument|InputOption|null
    {
        $attribute = $parameter->getAttribute(ConsoleArgument::class)
            ?? $parameter->getAttribute(ConsoleOption::class);

        $type = $parameter->getType();

        if (!$type->isScalar() && $type->getName() !== 'array') {
            return null;
        }

        $default = $parameter->isDefaultValueAvailable() ? $parameter->getDefaultValue() : null;

        if ($attribute instanceof ConsoleOption) {
            return new InputOption(
                name: Str::kebab($attribute->name ?? $parameter->getName()),
                shortcut: $attribute->shortcut ?? [],
                mode: match (true) {
                    $type->getName() === 'bool' => InputOption::VALUE_NONE,
                    $parameter->isDefaultValueAvailable() || $default !== null => InputOption::VALUE_OPTIONAL,
                    default => InputOption::VALUE_REQUIRED,
                },
                description: $attribute->description ?? '',
                default: $type->getName() !== 'bool' ? $default : null,
            );
        }

        return new InputArgument(
            name: Str::kebab($attribute->name ?? $parameter->getName()),
            mode: ($type->getName() === 'array' ? InputArgument::IS_ARRAY : 0)
                | ($parameter->isDefaultValueAvailable() ? InputArgument::OPTIONAL : InputArgument::REQUIRED),
            description: $attribute->description ?? '',
            default: $default,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function resolveInput(InputInterface $input): array
    {
        $inputArguments = $input->getArguments();

        // The first argument is always the command name, which we can ignore.
        unset($inputArguments['command']);

        $inputValues = array_merge($inputArguments, $input->getOptions());

        $map = [];

        foreach ($this->arguments as $parameterName => $argument) {
            $map[$parameterName] = $inputValues[$argument->getName()] ?? null;
        }

        return $map;
    }

    public function define(InputDefinition $definition): void
    {
        foreach ($this->arguments as $argument) {
            if ($argument instanceof InputOption) {
                $definition->addOption($argument);
            } else {
                $definition->addArgument($argument);
            }
        }
    }
}
