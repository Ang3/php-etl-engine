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
 * Limits the length of a text value (e.g. to fit a database column), in characters.
 *
 * "ellipsis" is appended to a truncated value and counted in the maximum length; with "word_boundary", the value is cut
 * at the end of the last whole word. Null is returned unchanged.
 */
final class TruncateTransformer implements FieldTransformerInterface
{
    use TransformerTrait;

    public const NAME = 'truncate';

    public function name(): string
    {
        return self::NAME;
    }

    public function optionsSchema(): OptionsSchema
    {
        return new OptionsSchema(
            new OptionDefinition('max_length', OptionType::Int, required: true, validator: static fn (mixed $value): ?string => \is_int($value) && $value > 0 ? null : 'The maximum length must be greater than 0.'),
            new OptionDefinition('ellipsis', OptionType::String, default: ''),
            new OptionDefinition('word_boundary', OptionType::Bool, default: false),
        );
    }

    public function transform(mixed $value, array $options, FieldMetadata $field, ContextInterface $context): mixed
    {
        if (null === $value) {
            return null;
        }

        $string = $this->stringify($value, $field);
        $maxLength = self::intOption($options, 'max_length');

        if (self::length($string) <= $maxLength) {
            return $string;
        }

        $ellipsis = self::stringOption($options, 'ellipsis');
        $keptLength = max(0, $maxLength - self::length($ellipsis));
        $kept = self::substring($string, $keptLength);
        $next = \function_exists('mb_substr') ? mb_substr($string, $keptLength, 1, 'UTF-8') : substr($string, $keptLength, 1);

        // The last word is removed only when it was cut
        if (self::boolOption($options, 'word_boundary') && 1 !== preg_match('/^\s$/u', $next)) {
            $boundary = preg_replace('/\s+\S*$/u', '', $kept);
            $kept = null === $boundary || '' === $boundary ? $kept : $boundary;
        }

        return self::substring(rtrim($kept).$ellipsis, $maxLength);
    }

    private static function length(string $value): int
    {
        return \function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : \strlen($value);
    }

    private static function substring(string $value, int $length): string
    {
        return \function_exists('mb_substr') ? mb_substr($value, 0, $length, 'UTF-8') : substr($value, 0, $length);
    }
}
