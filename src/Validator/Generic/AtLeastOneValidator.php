<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Validator\Generic;

use Ang3\Component\ETL\Contract\ContextInterface;
use Ang3\Component\ETL\Contract\RowValidatorInterface;
use Ang3\Component\ETL\Exception\RowValidationException;
use Ang3\Component\ETL\Options\OptionDefinition;
use Ang3\Component\ETL\Options\OptionsSchema;
use Ang3\Component\ETL\Options\OptionType;
use Ang3\Component\ETL\Rule\Condition;

/**
 * Requires at least "min" of the listed fields to be filled (one by default), e.g. a phone number or an email address.
 */
final class AtLeastOneValidator implements RowValidatorInterface
{
    public const NAME = 'at_least_one';

    public function name(): string
    {
        return self::NAME;
    }

    public function optionsSchema(): OptionsSchema
    {
        return new OptionsSchema(
            new OptionDefinition('fields', OptionType::List, required: true, itemType: OptionType::String, validator: static fn (mixed $value): ?string => \is_array($value) && \count($value) < 2 ? 'At least two fields are required.' : null),
            new OptionDefinition('min', OptionType::Int, default: 1, validator: static fn (mixed $value): ?string => \is_int($value) && $value > 0 ? null : 'The minimum must be greater than 0.'),
        );
    }

    public function validate(array $options, ContextInterface $context): void
    {
        $fields = array_values(array_filter((array) $options['fields'], 'is_string'));
        $min = $options['min'];
        \assert(\is_int($min));
        $filled = \count(array_filter($fields, static fn (string $field): bool => !Condition::isBlank($context->get($field))));

        if ($filled < $min) {
            throw new RowValidationException(message: sprintf('At least %d of the values "%s" must be filled.', $min, implode('", "', $fields)), fields: $fields, validator: self::NAME, details: ['min' => $min, 'filled' => $filled]);
        }
    }
}
