<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Filter\Generic;

use Ang3\Component\ETL\Contract\ContextInterface;
use Ang3\Component\ETL\Contract\RowFilterInterface;
use Ang3\Component\ETL\Options\OptionDefinition;
use Ang3\Component\ETL\Options\OptionsSchema;
use Ang3\Component\ETL\Options\OptionType;
use Ang3\Component\ETL\Result\SkipReason;
use Ang3\Component\ETL\Rule\Condition;
use Ang3\Component\ETL\Rule\ConditionOperator;

/**
 * Skips the rows matching a condition on one of their values (see Condition), e.g. total lines or zero amounts.
 *
 * "code" and "message" describe the skip reason.
 */
final class ValueFilter implements RowFilterInterface
{
    public const NAME = 'value';

    public function name(): string
    {
        return self::NAME;
    }

    public function optionsSchema(): OptionsSchema
    {
        return new OptionsSchema(
            ...Condition::optionDefinitions(),
            ...[
                new OptionDefinition('code', OptionType::String, default: 'filtered_value'),
                new OptionDefinition('message', OptionType::String, nullable: true),
            ],
        );
    }

    public function filter(array $options, ContextInterface $context): ?SkipReason
    {
        if (!Condition::matches($options, $context)) {
            return null;
        }

        \assert(\is_string($options['code']) && \is_string($options['field']) && $options['operator'] instanceof ConditionOperator);

        return new SkipReason(
            code: $options['code'],
            message: \is_string($options['message']) ? $options['message'] : sprintf('The value of "%s" matches the exclusion condition.', $options['field']),
            parameters: ['field' => $options['field'], 'operator' => $options['operator']->value],
        );
    }
}
