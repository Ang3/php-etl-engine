<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Rule;

use Ang3\Component\ETL\Contract\ContextInterface;
use Ang3\Component\ETL\Options\OptionDefinition;
use Ang3\Component\ETL\Options\OptionType;
use Ang3\Component\ETL\Text\StringHelper;

/**
 * A condition on a value of the row, declared through options and shared by the generic row filters and validators.
 *
 * Options (optionally prefixed, e.g. "when_field"): "field" (any context key: a processed field, else a raw input
 * column), "operator" ("equals", "not_equals", "in", "not_in", "empty", "not_empty", "matches"), "value" (for equals),
 * "values" (for in / not_in), "pattern" (for matches) and "case_sensitive" (false by default) and "ignore_accents" (false by default). Values are compared as
 * trimmed strings; with "matches", the case is left to the pattern.
 */
final class Condition
{
    /**
     * @return list<OptionDefinition>
     */
    public static function optionDefinitions(string $prefix = ''): array
    {
        return [
            new OptionDefinition($prefix.'field', OptionType::String, required: true),
            new OptionDefinition($prefix.'operator', OptionType::String, default: ConditionOperator::Equals, enum: ConditionOperator::class),
            new OptionDefinition($prefix.'value', nullable: true),
            new OptionDefinition($prefix.'values', OptionType::List, default: []),
            new OptionDefinition($prefix.'pattern', OptionType::String, nullable: true, validator: static fn (mixed $value): ?string => \is_string($value) && false === @preg_match($value, '')
                ? sprintf('The regular expression "%s" is invalid.', $value)
                : null),
            new OptionDefinition($prefix.'case_sensitive', OptionType::Bool, default: false),
            new OptionDefinition($prefix.'ignore_accents', OptionType::Bool, default: false),
        ];
    }

    /**
     * @param array<string, mixed> $options resolved options
     */
    public static function matches(array $options, ContextInterface $context, string $prefix = ''): bool
    {
        $field = $options[$prefix.'field'];
        \assert(\is_string($field));
        $value = $context->get($field);
        $caseSensitive = true === $options[$prefix.'case_sensitive'];
        $ignoreAccents = true === $options[$prefix.'ignore_accents'];

        $operator = $options[$prefix.'operator'];
        \assert($operator instanceof ConditionOperator);

        return match ($operator) {
            ConditionOperator::Empty => self::isBlank($value),
            ConditionOperator::NotEmpty => !self::isBlank($value),
            ConditionOperator::NotEquals => !self::equals($value, $options[$prefix.'value'], $caseSensitive, $ignoreAccents),
            ConditionOperator::In => self::in($value, $options[$prefix.'values'], $caseSensitive, $ignoreAccents),
            ConditionOperator::NotIn => !self::in($value, $options[$prefix.'values'], $caseSensitive, $ignoreAccents),
            ConditionOperator::Matches => \is_string($options[$prefix.'pattern']) && 1 === preg_match($options[$prefix.'pattern'], trim(StringHelper::normalizeSpaces(self::toString($value) ?? ''))),
            ConditionOperator::Equals => self::equals($value, $options[$prefix.'value'], $caseSensitive, $ignoreAccents),
        };
    }

    /**
     * Whether a value is missing: null, empty array, or a string made of whitespace only.
     */
    public static function isBlank(mixed $value): bool
    {
        return null === $value || [] === $value || (\is_string($value) && '' === trim(StringHelper::normalizeSpaces($value)));
    }

    private static function equals(mixed $value, mixed $expected, bool $caseSensitive, bool $ignoreAccents): bool
    {
        $left = self::normalize($value, $caseSensitive, $ignoreAccents);

        return null !== $left && $left === self::normalize($expected, $caseSensitive, $ignoreAccents);
    }

    private static function in(mixed $value, mixed $expected, bool $caseSensitive, bool $ignoreAccents): bool
    {
        $left = self::normalize($value, $caseSensitive, $ignoreAccents);

        if (null === $left || !\is_array($expected)) {
            return false;
        }

        foreach ($expected as $item) {
            if ($left === self::normalize($item, $caseSensitive, $ignoreAccents)) {
                return true;
            }
        }

        return false;
    }

    private static function normalize(mixed $value, bool $caseSensitive, bool $ignoreAccents): ?string
    {
        $string = self::toString($value);

        if (null === $string) {
            return null;
        }

        $string = trim(preg_replace('/\s+/u', ' ', StringHelper::normalizeSpaces($string)) ?? $string);
        $string = $ignoreAccents ? StringHelper::removeAccents($string) : $string;

        return $caseSensitive ? $string : StringHelper::lower($string);
    }

    private static function toString(mixed $value): ?string
    {
        return match (true) {
            \is_string($value) => $value,
            \is_int($value), \is_float($value) => (string) $value,
            \is_bool($value) => $value ? '1' : '0',
            $value instanceof \Stringable => (string) $value,
            $value instanceof \DateTimeInterface => $value->format(\DateTimeInterface::ATOM),
            default => null,
        };
    }
}
