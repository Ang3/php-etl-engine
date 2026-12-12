<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Transformer\Generic;

use Ang3\Component\ETL\Contract\ContextInterface;
use Ang3\Component\ETL\Contract\FieldTransformerInterface;
use Ang3\Component\ETL\Metadata\FieldMetadata;
use Ang3\Component\ETL\Options\OptionDefinition;
use Ang3\Component\ETL\Options\OptionsSchema;
use Ang3\Component\ETL\Options\OptionType;
use Ang3\Component\ETL\Text\StringHelper;
use Ang3\Component\ETL\Transformer\TransformerTrait;

/**
 * Splits a text value into parts, e.g. "a@x.com; b@y.com" or "Red|Green|Blue".
 *
 * - "separators": separator strings (default: ",", ";" and "|"), or "pattern": a regular expression;
 * - "trim" and "remove_empty" clean the parts (both enabled by default);
 * - "index": returns only one part (0 for the first one, -1 for the last one), null when it does not exist; without
 *   index, the list of the parts is returned.
 *
 * Null and empty values are returned as null.
 */
final class SplitTransformer implements FieldTransformerInterface
{
    use TransformerTrait;

    public const NAME = 'split';

    public function name(): string
    {
        return self::NAME;
    }

    public function optionsSchema(): OptionsSchema
    {
        return new OptionsSchema(
            new OptionDefinition('separators', OptionType::List, default: [',', ';', '|'], itemType: OptionType::String),
            new OptionDefinition('pattern', OptionType::String, nullable: true, validator: self::regexValidator()),
            new OptionDefinition('trim', OptionType::Bool, default: true),
            new OptionDefinition('remove_empty', OptionType::Bool, default: true),
            new OptionDefinition('index', OptionType::Int, nullable: true),
        );
    }

    public function transform(mixed $value, array $options, FieldMetadata $field, ContextInterface $context): mixed
    {
        if (null === $value) {
            return null;
        }

        $string = $this->stringify($value, $field);

        if ('' === trim(StringHelper::normalizeSpaces($string))) {
            return null;
        }

        $pattern = self::nullableStringOption($options, 'pattern');

        if (null === $pattern) {
            $separators = array_values(array_filter(self::stringListOption($options, 'separators'), static fn (string $separator): bool => '' !== $separator));
            $pattern = [] === $separators ? null : '/'.implode('|', array_map(static fn (string $separator): string => preg_quote($separator, '/'), $separators)).'/u';
        }

        $parts = null === $pattern ? [$string] : (preg_split($pattern, $string) ?: [$string]);

        if (self::boolOption($options, 'trim')) {
            $parts = array_map(static fn (string $part): string => trim(StringHelper::normalizeSpaces($part)), $parts);
        }

        if (self::boolOption($options, 'remove_empty')) {
            $parts = array_filter($parts, static fn (string $part): bool => '' !== $part);
        }

        $parts = array_values($parts);
        $index = self::nullableIntOption($options, 'index');

        if (null === $index) {
            return $parts;
        }

        return $parts[$index < 0 ? \count($parts) + $index : $index] ?? null;
    }
}
