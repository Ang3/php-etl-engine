<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Transformer\Generic;

use Ang3\Component\ETL\Contract\ContextInterface;
use Ang3\Component\ETL\Contract\Enum\EtlErrorCode;
use Ang3\Component\ETL\Contract\FieldTransformerInterface;
use Ang3\Component\ETL\Metadata\FieldMetadata;
use Ang3\Component\ETL\Options\OptionDefinition;
use Ang3\Component\ETL\Options\OptionsSchema;
use Ang3\Component\ETL\Options\OptionType;
use Ang3\Component\ETL\Text\StringHelper;
use Ang3\Component\ETL\Transformer\TransformerTrait;

/**
 * Maps source values to target values through a correspondence table.
 *
 * Keys are compared as strings, trimmed (inner spaces collapsed) and case-insensitively by default, and accents can be
 * ignored ("ignore_accents"). "unknown" decides what happens to a value
 * missing from the table: "error", "pass" (unchanged), "default" (the "default" option) or "null". Null is returned
 * unchanged.
 */
final class MapTransformer implements FieldTransformerInterface
{
    use TransformerTrait;

    public const NAME = 'map';

    public function name(): string
    {
        return self::NAME;
    }

    public function optionsSchema(): OptionsSchema
    {
        return new OptionsSchema(
            new OptionDefinition('map', OptionType::Map, required: true),
            new OptionDefinition('unknown', OptionType::String, default: 'error', allowedValues: ['error', 'pass', 'default', 'null']),
            new OptionDefinition('default'),
            new OptionDefinition('case_sensitive', OptionType::Bool, default: false),
            new OptionDefinition('trim', OptionType::Bool, default: true),
            new OptionDefinition('ignore_accents', OptionType::Bool, default: false),
        );
    }

    public function transform(mixed $value, array $options, FieldMetadata $field, ContextInterface $context): mixed
    {
        if (null === $value) {
            return null;
        }

        $caseSensitive = self::boolOption($options, 'case_sensitive');
        $trim = self::boolOption($options, 'trim');
        $ignoreAccents = self::boolOption($options, 'ignore_accents');
        $key = $this->normalizeKey($this->stringify($value, $field), $caseSensitive, $trim, $ignoreAccents);

        foreach (self::mapOption($options, 'map') as $source => $target) {
            if ($this->normalizeKey((string) $source, $caseSensitive, $trim, $ignoreAccents) === $key) {
                return $target;
            }
        }

        return match (self::stringOption($options, 'unknown')) {
            'pass' => $value,
            'default' => $options['default'],
            'null' => null,
            default => throw $this->invalid($field, $value, EtlErrorCode::UnmappedValue, sprintf('The value "%s" of field "%s" has no correspondence.', $key, $field->reference)),
        };
    }

    private function normalizeKey(string $key, bool $caseSensitive, bool $trim, bool $ignoreAccents): string
    {
        if ($trim) {
            $key = trim(preg_replace('/\s+/u', ' ', StringHelper::normalizeSpaces($key)) ?? $key);
        }

        if ($ignoreAccents) {
            $key = StringHelper::removeAccents($key);
        }

        return $caseSensitive ? $key : StringHelper::lower($key);
    }
}
