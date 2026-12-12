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
 * Requires values: every listed field must be filled.
 *
 * With the "when_*" condition options (see Condition), the fields are required only when the condition matches, e.g.
 * "the company name is required when the customer type is 'company'".
 */
final class RequiredValidator implements RowValidatorInterface
{
    public const NAME = 'required';

    public function name(): string
    {
        return self::NAME;
    }

    public function optionsSchema(): OptionsSchema
    {
        $condition = array_map(
            // The condition is optional: its field is not required here
            static fn (OptionDefinition $definition): OptionDefinition => 'when_field' === $definition->name
                ? new OptionDefinition('when_field', OptionType::String, nullable: true)
                : $definition,
            Condition::optionDefinitions('when_'),
        );

        return new OptionsSchema(
            new OptionDefinition('fields', OptionType::List, required: true, itemType: OptionType::String, validator: static fn (mixed $value): ?string => [] === $value ? 'At least one field is required.' : null),
            ...$condition,
        );
    }

    public function validate(array $options, ContextInterface $context): void
    {
        if (null !== $options['when_field'] && !Condition::matches($options, $context, 'when_')) {
            return;
        }

        $fields = $options['fields'];
        \assert(\is_array($fields));
        $missing = array_values(array_filter($fields, static fn (mixed $field): bool => \is_string($field) && Condition::isBlank($context->get($field))));

        if ([] !== $missing) {
            throw new RowValidationException(message: sprintf('The value(s) "%s" are required.', implode('", "', $missing)), fields: $missing, validator: self::NAME, details: ['condition' => \is_string($options['when_field']) ? $options['when_field'] : null]);
        }
    }
}
