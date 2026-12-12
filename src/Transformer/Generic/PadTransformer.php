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
use Ang3\Component\ETL\Transformer\TransformerTrait;

/**
 * Pads a value to a minimum length, e.g. codes whose leading zeros were lost by a spreadsheet ("1000" → "01000").
 *
 * A longer value is never truncated. Null and empty values are returned unchanged.
 */
final class PadTransformer implements FieldTransformerInterface
{
    use TransformerTrait;

    public const NAME = 'pad';

    public function name(): string
    {
        return self::NAME;
    }

    public function optionsSchema(): OptionsSchema
    {
        return new OptionsSchema(
            new OptionDefinition('length', OptionType::Int, required: true, validator: static fn (mixed $value): ?string => \is_int($value) && $value > 0 ? null : 'The length must be greater than 0.'),
            new OptionDefinition('character', OptionType::String, default: '0', validator: static fn (mixed $value): ?string => '' === $value ? 'The padding character cannot be empty.' : null),
            new OptionDefinition('side', OptionType::String, default: 'left', allowedValues: ['left', 'right']),
        );
    }

    public function transform(mixed $value, array $options, FieldMetadata $field, ContextInterface $context): mixed
    {
        if (null === $value || '' === $value) {
            return $value;
        }

        $string = $this->stringify($value, $field);
        $length = \function_exists('mb_strlen') ? mb_strlen($string, 'UTF-8') : \strlen($string);
        $missing = self::intOption($options, 'length') - $length;

        if ($missing <= 0) {
            return $string;
        }

        $padding = str_repeat(self::stringOption($options, 'character'), $missing);
        $padding = \function_exists('mb_substr') ? mb_substr($padding, 0, $missing, 'UTF-8') : substr($padding, 0, $missing);

        return 'left' === self::stringOption($options, 'side') ? $padding.$string : $string.$padding;
    }
}
