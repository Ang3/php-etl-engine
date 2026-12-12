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

/**
 * Skips the rows whose values are all blank (empty or whitespace only).
 *
 * "columns" restricts the check to some input columns (all the columns of the input row by default).
 */
final class BlankRowFilter implements RowFilterInterface
{
    public const NAME = 'blank_row';

    public function name(): string
    {
        return self::NAME;
    }

    public function optionsSchema(): OptionsSchema
    {
        return new OptionsSchema(
            new OptionDefinition('columns', OptionType::List, default: [], itemType: OptionType::String),
        );
    }

    public function filter(array $options, ContextInterface $context): ?SkipReason
    {
        $columns = $options['columns'];
        \assert(\is_array($columns));
        $values = [] === $columns
            ? $context->input()->all()
            : array_map(static fn (mixed $column): mixed => \is_string($column) ? $context->getInput($column) : null, $columns);

        foreach ($values as $value) {
            if (!Condition::isBlank($value)) {
                return null;
            }
        }

        return new SkipReason(self::NAME, 'The row is blank.');
    }
}
