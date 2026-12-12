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
use Ang3\Component\ETL\Transformer\TransformerTrait;

/**
 * Replaces the parts of a text value matching a regular expression ("replacement" may use $1, ${name}...).
 *
 * "limit" caps the number of replacements (-1: no limit). Null is returned unchanged.
 */
final class RegexReplaceTransformer implements FieldTransformerInterface
{
    use TransformerTrait;

    public const NAME = 'regex_replace';

    public function name(): string
    {
        return self::NAME;
    }

    public function optionsSchema(): OptionsSchema
    {
        return new OptionsSchema(
            new OptionDefinition('pattern', OptionType::String, required: true, validator: self::regexValidator()),
            new OptionDefinition('replacement', OptionType::String, default: ''),
            new OptionDefinition('limit', OptionType::Int, default: -1, validator: static fn (mixed $value): ?string => \is_int($value) && ($value > 0 || -1 === $value)
                ? null
                : 'The limit must be a positive integer, or -1 for no limit.'),
        );
    }

    public function transform(mixed $value, array $options, FieldMetadata $field, ContextInterface $context): mixed
    {
        if (null === $value) {
            return null;
        }

        $pattern = self::stringOption($options, 'pattern');
        $result = preg_replace($pattern, self::stringOption($options, 'replacement'), $this->stringify($value, $field), self::intOption($options, 'limit'));

        if (null === $result) {
            throw $this->invalid($field, $value, EtlErrorCode::PatternMismatch, sprintf('The value of field "%s" could not be processed by the pattern: %s.', $field->reference, preg_last_error_msg()), ['pattern' => $pattern]);
        }

        return $result;
    }
}
