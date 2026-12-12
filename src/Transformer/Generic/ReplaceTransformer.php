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
 * Replaces substrings by others, without regular expression, e.g. {"St ": "Saint ", "Av.": "Avenue"}.
 *
 * The replacements are applied in their order. Use "regex_replace" for patterns, "map" for whole values. Null is
 * returned unchanged.
 */
final class ReplaceTransformer implements FieldTransformerInterface
{
    use TransformerTrait;

    public const NAME = 'replace';

    public function name(): string
    {
        return self::NAME;
    }

    public function optionsSchema(): OptionsSchema
    {
        return new OptionsSchema(
            new OptionDefinition('replacements', OptionType::Map, required: true, itemType: OptionType::String),
            new OptionDefinition('case_sensitive', OptionType::Bool, default: true),
        );
    }

    public function transform(mixed $value, array $options, FieldMetadata $field, ContextInterface $context): mixed
    {
        if (null === $value) {
            return null;
        }

        $string = $this->stringify($value, $field);
        $caseSensitive = self::boolOption($options, 'case_sensitive');

        foreach (self::mapOption($options, 'replacements') as $search => $replacement) {
            $search = (string) $search;

            if ('' === $search || !\is_string($replacement)) {
                continue;
            }

            $string = $caseSensitive ? str_replace($search, $replacement, $string) : str_ireplace($search, $replacement, $string);
        }

        return $string;
    }
}
