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
 * Extracts a part of a text value with a regular expression (e.g. a zip code out of a "zip code + city" column).
 *
 * "group" is the index or the name of the capturing group to return (0: the whole match). "on_no_match" decides what
 * happens when the pattern does not match: "error", "null" or "pass" (unchanged). Null is returned unchanged.
 */
final class RegexExtractTransformer implements FieldTransformerInterface
{
    use TransformerTrait;

    public const NAME = 'regex_extract';

    public function name(): string
    {
        return self::NAME;
    }

    public function optionsSchema(): OptionsSchema
    {
        return new OptionsSchema(
            new OptionDefinition('pattern', OptionType::String, required: true, validator: self::regexValidator()),
            new OptionDefinition('group', default: 0, validator: static fn (mixed $value): ?string => (\is_int($value) && $value >= 0) || (\is_string($value) && '' !== $value)
                ? null
                : 'The group must be a positive index or a group name.'),
            new OptionDefinition('on_no_match', OptionType::String, default: 'error', allowedValues: ['error', 'null', 'pass']),
            new OptionDefinition('trim', OptionType::Bool, default: true),
            new OptionDefinition('empty_to_null', OptionType::Bool, default: true),
        );
    }

    public function transform(mixed $value, array $options, FieldMetadata $field, ContextInterface $context): mixed
    {
        if (null === $value) {
            return null;
        }

        $string = $this->stringify($value, $field);
        $pattern = self::stringOption($options, 'pattern');
        $group = $options['group'];
        \assert(\is_int($group) || \is_string($group));

        if (1 !== preg_match($pattern, $string, $matches)) {
            return match (self::stringOption($options, 'on_no_match')) {
                'null' => null,
                'pass' => $value,
                default => throw $this->invalid($field, $value, EtlErrorCode::PatternMismatch, sprintf('The value of field "%s" does not match the expected pattern.', $field->reference), ['pattern' => $pattern]),
            };
        }

        $extracted = $matches[$group] ?? '';

        if (self::boolOption($options, 'trim')) {
            $extracted = trim(StringHelper::normalizeSpaces($extracted));
        }

        return '' === $extracted && self::boolOption($options, 'empty_to_null') ? null : $extracted;
    }
}
