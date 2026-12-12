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
 * Keeps only some kinds of characters, e.g. the digits of a code or of a reference ("N° 12-345 B" → "12345").
 *
 * "keep": "digits", "letters" (any alphabet) or "alphanumeric"; "extra" lists other characters to keep (e.g. "+" or
 * " "). "empty_to_null" (default) returns null when nothing is kept. Null is returned unchanged.
 */
final class KeepCharactersTransformer implements FieldTransformerInterface
{
    use TransformerTrait;

    public const NAME = 'keep_characters';

    public function name(): string
    {
        return self::NAME;
    }

    public function optionsSchema(): OptionsSchema
    {
        return new OptionsSchema(
            new OptionDefinition('keep', OptionType::String, required: true, allowedValues: ['digits', 'letters', 'alphanumeric']),
            new OptionDefinition('extra', OptionType::String, default: ''),
            new OptionDefinition('empty_to_null', OptionType::Bool, default: true),
        );
    }

    public function transform(mixed $value, array $options, FieldMetadata $field, ContextInterface $context): mixed
    {
        if (null === $value) {
            return null;
        }

        $class = match (self::stringOption($options, 'keep')) {
            'digits' => '\d',
            'letters' => '\p{L}',
            default => '\p{L}\d',
        };
        $extra = preg_quote(self::stringOption($options, 'extra'), '/');
        $string = StringHelper::normalizeSpaces($this->stringify($value, $field));
        $string = preg_replace(sprintf('/[^%s%s]/u', $class, $extra), '', $string) ?? preg_replace(sprintf('/[^%s%s]/', str_replace('\p{L}', 'a-zA-Z', $class), $extra), '', $string) ?? '';

        return '' === $string && self::boolOption($options, 'empty_to_null') ? null : $string;
    }
}
