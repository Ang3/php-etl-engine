<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Options;

use Ang3\Component\ETL\Configuration\ConfigurationViolation;
use Ang3\Component\ETL\Configuration\ConfigurationViolationCode;
use Ang3\Component\ETL\Exception\InvalidConfigurationException;

/**
 * Describes and resolves the options of a configurable component.
 *
 * Resolution applies the defaults, rejects unknown keys and checks types, allowed values and custom validators.
 * It collects every violation before failing, with paths relative to the options (e.g. "formats[1]").
 */
final class OptionsSchema
{
    /**
     * @var array<string, OptionDefinition>
     */
    private readonly array $definitions;

    /**
     * Validator of the resolved options as a whole.
     *
     * @var (\Closure(array<string, mixed>): array<string, string>)|null
     */
    private ?\Closure $validator = null;

    public function __construct(OptionDefinition ...$definitions)
    {
        $indexed = [];

        foreach ($definitions as $definition) {
            if (\array_key_exists($definition->name, $indexed)) {
                throw new \InvalidArgumentException(sprintf('The option "%s" is declared twice.', $definition->name));
            }

            $indexed[$definition->name] = $definition;
        }

        $this->definitions = $indexed;
    }

    /**
     * Returns a copy of the schema validating the resolved options as a whole, once every option is valid: e.g. to compare
     * two options, or to check them with the component they configure.
     *
     * @param \Closure(array<string, mixed>): array<string, string> $validator returns the error messages by path (e.g.
     *                                                                         "max" or "formats[1]"), empty when valid
     */
    public function withValidator(\Closure $validator): self
    {
        $schema = clone $this;
        $schema->validator = $validator;

        return $schema;
    }

    public static function empty(): self
    {
        return new self();
    }

    /**
     * @return list<OptionDefinition>
     */
    public function definitions(): array
    {
        return array_values($this->definitions);
    }

    public function has(string $name): bool
    {
        return \array_key_exists($name, $this->definitions);
    }

    public function get(string $name): OptionDefinition
    {
        return $this->definitions[$name] ?? throw new \OutOfBoundsException(sprintf('The option "%s" is not declared.', $name));
    }

    /**
     * @param array<array-key, mixed> $options
     *
     * @return array<string, mixed>
     *
     * @throws InvalidConfigurationException
     */
    public function resolve(array $options): array
    {
        $violations = [];
        $resolved = [];

        foreach ($options as $name => $value) {
            if (!\is_string($name) || !\array_key_exists($name, $this->definitions)) {
                $violations[] = new ConfigurationViolation(
                    path: (string) $name,
                    code: ConfigurationViolationCode::UnknownOption,
                    message: sprintf('The option "%s" does not exist.', $name),
                    parameters: ['option' => (string) $name],
                );
            }
        }

        foreach ($this->definitions as $name => $definition) {
            if (!\array_key_exists($name, $options)) {
                if ($definition->required) {
                    $violations[] = new ConfigurationViolation(
                        path: $name,
                        code: ConfigurationViolationCode::MissingOption,
                        message: sprintf('The option "%s" is required.', $name),
                        parameters: ['option' => $name],
                    );

                    continue;
                }

                $resolved[$name] = self::enumCases($definition, self::enumValues($definition, $definition->default));

                continue;
            }

            // The cases of an enum are accepted as well as their backed values
            $value = self::enumValues($definition, $options[$name]);
            $valueViolations = $this->validateValue($definition, $value, $name);

            if ([] !== $valueViolations) {
                array_push($violations, ...$valueViolations);

                continue;
            }

            $resolved[$name] = self::enumCases($definition, $this->castValue($definition->type, $value));
        }

        if ([] === $violations && null !== $this->validator) {
            foreach (($this->validator)($resolved) as $path => $message) {
                $option = (string) preg_replace('/[.\[].*$/', '', $path);
                $violations[] = new ConfigurationViolation(
                    path: $path,
                    code: ConfigurationViolationCode::InvalidOptionValue,
                    message: $message,
                    parameters: ['option' => $option],
                );
            }
        }

        if ([] !== $violations) {
            throw new InvalidConfigurationException($violations);
        }

        return $resolved;
    }

    /**
     * @return list<ConfigurationViolation>
     */
    private function validateValue(OptionDefinition $definition, mixed $value, string $path): array
    {
        if (null === $value) {
            if ($definition->nullable || OptionType::Mixed === $definition->type) {
                return [];
            }

            return [$this->typeViolation($path, $definition->type, $value)];
        }

        if (!self::matchesType($definition->type, $value)) {
            return [$this->typeViolation($path, $definition->type, $value)];
        }

        $violations = [];

        if (null !== $definition->itemType && \is_array($value)) {
            foreach ($value as $key => $item) {
                if (!self::matchesType($definition->itemType, $item)) {
                    $itemPath = OptionType::List === $definition->type ? sprintf('%s[%d]', $path, $key) : sprintf('%s.%s', $path, $key);
                    $violations[] = $this->typeViolation($itemPath, $definition->itemType, $item);
                }
            }
        }

        // The items of a list of an enum
        if (null !== $definition->enum && OptionType::List === $definition->type && \is_array($value) && [] === $violations) {
            foreach ($value as $key => $item) {
                if (!(\is_int($item) || \is_string($item)) || null === $definition->enum::tryFrom($item)) {
                    $violations[] = new ConfigurationViolation(
                        path: sprintf('%s[%d]', $path, $key),
                        code: ConfigurationViolationCode::InvalidOptionValue,
                        message: sprintf('The items of the option "%s" must be among "%s".', $definition->name, implode('", "', array_map(static fn (\BackedEnum $case): string => (string) $case->value, $definition->enum::cases()))),
                        parameters: ['option' => $definition->name],
                    );
                }
            }
        }

        if ([] !== $definition->allowedValues && !\in_array($value, $definition->allowedValues, true)) {
            $violations[] = new ConfigurationViolation(
                path: $path,
                code: ConfigurationViolationCode::InvalidOptionValue,
                message: sprintf(
                    'The option "%s" must be one of "%s".',
                    $definition->name,
                    implode('", "', array_map(static fn (int|float|string|bool $allowed): string => var_export($allowed, true), $definition->allowedValues)),
                ),
                parameters: ['option' => $definition->name],
            );
        }

        if ([] === $violations && null !== $definition->validator) {
            $error = ($definition->validator)($value);

            if (null !== $error) {
                $violations[] = new ConfigurationViolation(
                    path: $path,
                    code: ConfigurationViolationCode::InvalidOptionValue,
                    message: $error,
                    parameters: ['option' => $definition->name],
                );
            }
        }

        return $violations;
    }

    private static function matchesType(OptionType $type, mixed $value): bool
    {
        return match ($type) {
            OptionType::String => \is_string($value),
            OptionType::Int => \is_int($value),
            OptionType::Float, OptionType::Number => \is_int($value) || \is_float($value),
            OptionType::Bool => \is_bool($value),
            OptionType::List => \is_array($value) && array_is_list($value),
            // PHP turns numeric string keys into integers (e.g. a decoded JSON object {"0": "a"} becomes a list)
            OptionType::Map => \is_array($value),
            OptionType::Mixed => true,
        };
    }

    private function castValue(OptionType $type, mixed $value): mixed
    {
        return OptionType::Float === $type && \is_int($value) ? (float) $value : $value;
    }

    private function typeViolation(string $path, OptionType $expected, mixed $value): ConfigurationViolation
    {
        return new ConfigurationViolation(
            path: $path,
            code: ConfigurationViolationCode::InvalidOptionType,
            message: sprintf('Expected a value of type "%s", got "%s".', $expected->value, get_debug_type($value)),
            parameters: ['expected' => $expected->value, 'actual' => get_debug_type($value)],
        );
    }

    /**
     * Replaces the cases of the enum of the option by their backed values, to validate them like any value.
     */
    private static function enumValues(OptionDefinition $definition, mixed $value): mixed
    {
        if (null === $definition->enum) {
            return $value;
        }

        if ($value instanceof \BackedEnum) {
            return $value->value;
        }

        return \is_array($value) ? array_map(static fn (mixed $item): mixed => $item instanceof \BackedEnum ? $item->value : $item, $value) : $value;
    }

    /**
     * Resolves the backed values of the enum of the option as its cases.
     */
    private static function enumCases(OptionDefinition $definition, mixed $value): mixed
    {
        $enum = $definition->enum;

        if (null === $enum || null === $value) {
            return $value;
        }

        if (\is_array($value)) {
            return array_map(static fn (mixed $item): mixed => \is_int($item) || \is_string($item) ? $enum::from($item) : $item, $value);
        }

        return \is_int($value) || \is_string($value) ? $enum::from($value) : $value;
    }
}
