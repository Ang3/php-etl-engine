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
use Ang3\Component\ETL\Rule\Condition;
use Ang3\Component\ETL\Transformer\TransformerTrait;

/**
 * Returns the first filled value among the value of the step and other values of the row, e.g. the first phone number
 * among "Mobile", "Phone 1" and "Phone 2".
 *
 * Unlike the aliases of a source (the first existing column), it skips the blank values. "fields" lists the other
 * values, read like a template placeholder: a processed field, else a raw input column. "include_value" (default)
 * considers the value of the step first.
 */
final class CoalesceTransformer implements FieldTransformerInterface
{
    use TransformerTrait;

    public const NAME = 'coalesce';

    public function name(): string
    {
        return self::NAME;
    }

    public function optionsSchema(): OptionsSchema
    {
        return new OptionsSchema(
            new OptionDefinition('fields', OptionType::List, required: true, itemType: OptionType::String),
            new OptionDefinition('include_value', OptionType::Bool, default: true),
        );
    }

    public function transform(mixed $value, array $options, FieldMetadata $field, ContextInterface $context): mixed
    {
        if (self::boolOption($options, 'include_value') && !Condition::isBlank($value)) {
            return $value;
        }

        foreach (self::stringListOption($options, 'fields') as $key) {
            $candidate = $context->get($key);

            if (!Condition::isBlank($candidate)) {
                return $candidate;
            }
        }

        return null;
    }
}
