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
 * Changes the case of a text value.
 *
 * Modes: "upper", "lower", "title" (first letter of each word, words being separated by the title delimiters),
 * "sentence" (lower-cased, then first letter upper-cased) and "capitalize" (first letter upper-cased, the rest unchanged).
 */
final class CaseTransformer implements FieldTransformerInterface
{
    use TransformerTrait;

    public const NAME = 'case';

    public function name(): string
    {
        return self::NAME;
    }

    public function optionsSchema(): OptionsSchema
    {
        return new OptionsSchema(
            new OptionDefinition('mode', OptionType::String, required: true, allowedValues: ['upper', 'lower', 'title', 'sentence', 'capitalize']),
            new OptionDefinition('title_delimiters', OptionType::String, default: " \t-'’"),
        );
    }

    public function transform(mixed $value, array $options, FieldMetadata $field, ContextInterface $context): mixed
    {
        if (null === $value) {
            return null;
        }

        $value = $this->stringify($value, $field);

        return match (self::stringOption($options, 'mode')) {
            'upper' => StringHelper::upper($value),
            'lower' => StringHelper::lower($value),
            'title' => StringHelper::title($value, self::stringOption($options, 'title_delimiters')),
            'sentence' => StringHelper::capitalize(StringHelper::lower($value)),
            default => StringHelper::capitalize($value),
        };
    }
}
