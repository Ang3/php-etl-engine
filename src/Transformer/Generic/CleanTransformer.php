<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Transformer\Generic;

use Ang3\Component\ETL\Contract\ContextInterface;
use Ang3\Component\ETL\Contract\NamedFieldTransformerInterface;
use Ang3\Component\ETL\Metadata\FieldMetadata;
use Ang3\Component\ETL\Options\OptionDefinition;
use Ang3\Component\ETL\Options\OptionsSchema;
use Ang3\Component\ETL\Options\OptionType;

/**
 * Cleans a text value: Unicode spaces, control characters, line breaks, whitespace, null markers and empty values.
 *
 * Scalars and Stringable objects are converted to strings first; null is returned unchanged.
 */
final class CleanTransformer implements NamedFieldTransformerInterface
{
    use GenericTransformerTrait;

    public const NAME = 'clean';

    public function name(): string
    {
        return self::NAME;
    }

    public function optionsSchema(): OptionsSchema
    {
        return new OptionsSchema(
            new OptionDefinition('trim', OptionType::Bool, default: true),
            new OptionDefinition('characters', OptionType::String, default: " \t\n\r\0\x0B"),
            new OptionDefinition('unicode_spaces', OptionType::Bool, default: true),
            new OptionDefinition('remove_control_characters', OptionType::Bool, default: false),
            new OptionDefinition('remove_line_breaks', OptionType::Bool, default: false),
            new OptionDefinition('collapse_whitespace', OptionType::Bool, default: false),
            new OptionDefinition('null_values', OptionType::List, default: [], itemType: OptionType::String),
            new OptionDefinition('null_values_case_sensitive', OptionType::Bool, default: false),
            new OptionDefinition('empty_to_null', OptionType::Bool, default: true),
        );
    }

    public function transform(mixed $value, array $options, FieldMetadata $field, ContextInterface $context): mixed
    {
        if (null === $value) {
            return null;
        }

        $value = $this->stringify($value, $field);

        if (self::boolOption($options, 'unicode_spaces')) {
            $value = StringHelper::normalizeSpaces($value);
        }

        if (self::boolOption($options, 'remove_control_characters')) {
            // Keeps tabs and line breaks, handled by the dedicated options
            $value = preg_replace('/[^\P{Cc}\t\n\r]/u', '', $value) ?? preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $value) ?? $value;
        }

        if (self::boolOption($options, 'remove_line_breaks')) {
            $value = str_replace(["\r\n", "\r", "\n"], ' ', $value);
        }

        if (self::boolOption($options, 'collapse_whitespace')) {
            $value = preg_replace('/\s+/u', ' ', $value) ?? preg_replace('/\s+/', ' ', $value) ?? $value;
        }

        if (self::boolOption($options, 'trim')) {
            $value = trim($value, self::stringOption($options, 'characters'));
        }

        if ($this->isNullMarker($value, self::stringListOption($options, 'null_values'), self::boolOption($options, 'null_values_case_sensitive'))) {
            return null;
        }

        return '' === $value && self::boolOption($options, 'empty_to_null') ? null : $value;
    }

    /**
     * @param list<string> $markers
     */
    private function isNullMarker(string $value, array $markers, bool $caseSensitive): bool
    {
        if (!$caseSensitive) {
            $value = StringHelper::lower($value);
            $markers = array_map(StringHelper::lower(...), $markers);
        }

        return \in_array($value, $markers, true);
    }
}
