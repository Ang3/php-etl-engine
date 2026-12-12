<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Transformer;

use Ang3\Component\ETL\Contract\Enum\EtlErrorCode;
use Ang3\Component\ETL\Exception\InvalidFieldValueException;
use Ang3\Component\ETL\Exception\UnsupportedFieldValueException;
use Ang3\Component\ETL\Metadata\FieldMetadata;

/**
 * Helpers for the transformers: conversion of the values to strings, typed access to the resolved options, validation
 * errors carrying the transformer name, and validators of regular expression and timezone options.
 *
 * Used by the generic transformers, and available to custom transformers and bridges.
 */
trait TransformerTrait
{
    abstract public function name(): string;

    /**
     * Converts a scalar or Stringable value to a string, booleans becoming "1" or "0".
     *
     * @throws UnsupportedFieldValueException
     */
    protected function stringify(mixed $value, FieldMetadata $field): string
    {
        return match (true) {
            \is_string($value) => $value,
            \is_int($value), \is_float($value) => (string) $value,
            \is_bool($value) => $value ? '1' : '0',
            $value instanceof \Stringable => (string) $value,
            default => throw new UnsupportedFieldValueException($field, $value, 'a scalar value'),
        };
    }

    /**
     * @param array<string, scalar|null> $details
     */
    protected function invalid(FieldMetadata $field, mixed $value, EtlErrorCode $code, string $message, array $details = []): InvalidFieldValueException
    {
        return new InvalidFieldValueException(
            field: $field,
            value: $value,
            message: $message,
            errorCode: $code,
            details: ['transformer' => $this->name()] + $details,
        );
    }

    /**
     * @param array<string, mixed> $options
     */
    protected static function boolOption(array $options, string $name): bool
    {
        \assert(\is_bool($options[$name] ?? null));

        return $options[$name];
    }

    /**
     * @param array<string, mixed> $options
     */
    protected static function stringOption(array $options, string $name): string
    {
        \assert(\is_string($options[$name] ?? null));

        return $options[$name];
    }

    /**
     * @param array<string, mixed> $options
     */
    protected static function nullableStringOption(array $options, string $name): ?string
    {
        $value = $options[$name] ?? null;
        \assert(null === $value || \is_string($value));

        return $value;
    }

    /**
     * @param array<string, mixed> $options
     */
    protected static function intOption(array $options, string $name): int
    {
        \assert(\is_int($options[$name] ?? null));

        return $options[$name];
    }

    /**
     * @param array<string, mixed> $options
     */
    protected static function nullableIntOption(array $options, string $name): ?int
    {
        $value = $options[$name] ?? null;
        \assert(null === $value || \is_int($value));

        return $value;
    }

    /**
     * @param array<string, mixed> $options
     */
    protected static function nullableNumberOption(array $options, string $name): int|float|null
    {
        $value = $options[$name] ?? null;
        \assert(null === $value || \is_int($value) || \is_float($value));

        return $value;
    }

    /**
     * @param array<string, mixed> $options
     *
     * @return list<string>
     */
    protected static function stringListOption(array $options, string $name): array
    {
        $value = $options[$name] ?? [];
        \assert(\is_array($value));

        return array_values(array_map(static fn (mixed $item): string => \is_string($item) ? $item : '', $value));
    }

    /**
     * @param array<string, mixed> $options
     *
     * @return array<array-key, mixed>
     */
    protected static function mapOption(array $options, string $name): array
    {
        $value = $options[$name] ?? [];
        \assert(\is_array($value));

        return $value;
    }

    /**
     * Validator of a regular expression option.
     *
     * @return \Closure(mixed): (string|null)
     */
    protected static function regexValidator(): \Closure
    {
        return static fn (mixed $value): ?string => \is_string($value) && false === @preg_match($value, '')
            ? sprintf('The regular expression "%s" is invalid.', $value)
            : null;
    }

    /**
     * Validator of a timezone identifier option.
     *
     * @return \Closure(mixed): (string|null)
     */
    protected static function timezoneValidator(): \Closure
    {
        return static function (mixed $value): ?string {
            if (!\is_string($value)) {
                return null;
            }

            try {
                new \DateTimeZone($value);
            } catch (\Exception) {
                return sprintf('The timezone "%s" is invalid.', $value);
            }

            return null;
        };
    }
}
