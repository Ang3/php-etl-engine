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

/**
 * Compares a value with another value of the row ("right") or with a fixed value ("value"), e.g. "the due date must
 * not be before the issue date" or "the paid amount must not exceed the total".
 *
 * Numbers, dates (DateTimeInterface) and strings are compared; comparing values of different kinds is an error.
 * "operator": "lt", "lte", "gt", "gte", "eq" or "neq". When a value is missing, the rule is ignored, unless
 * "allow_missing" is false.
 */
final class CompareValidator implements RowValidatorInterface
{
    public const NAME = 'compare';

    private const OPERATOR_LABELS = ['lt' => '<', 'lte' => '<=', 'gt' => '>', 'gte' => '>=', 'eq' => '=', 'neq' => '!='];

    public function name(): string
    {
        return self::NAME;
    }

    public function optionsSchema(): OptionsSchema
    {
        return new OptionsSchema(
            new OptionDefinition('left', OptionType::String, required: true),
            new OptionDefinition('operator', OptionType::String, required: true, allowedValues: array_keys(self::OPERATOR_LABELS)),
            new OptionDefinition('right', OptionType::String, nullable: true),
            new OptionDefinition('value', nullable: true),
            new OptionDefinition('allow_missing', OptionType::Bool, default: true),
        );
    }

    public function validate(array $options, ContextInterface $context): void
    {
        $leftField = $options['left'];
        $operator = $options['operator'];
        $rightField = $options['right'];
        \assert(\is_string($leftField) && \is_string($operator) && (null === $rightField || \is_string($rightField)));

        $left = $context->get($leftField);
        $right = null === $rightField ? $options['value'] : $context->get($rightField);
        $rightLabel = $rightField ?? (\is_scalar($options['value']) ? (string) $options['value'] : 'null');
        $fields = array_values(array_filter([$leftField, $rightField], 'is_string'));

        if (null === $left || null === $right || '' === $left || '' === $right) {
            if (true === $options['allow_missing']) {
                return;
            }

            throw new RowValidationException(sprintf('The values "%s" and "%s" are required to be compared.', $leftField, $rightLabel), $fields, self::NAME, ['operator' => $operator]);
        }

        $comparison = self::compare($left, $right, $leftField, $rightLabel);
        $valid = match ($operator) {
            'lt' => $comparison < 0,
            'lte' => $comparison <= 0,
            'gt' => $comparison > 0,
            'gte' => $comparison >= 0,
            'eq' => 0 === $comparison,
            default => 0 !== $comparison,
        };

        if (!$valid) {
            throw new RowValidationException(message: sprintf('The value "%s" must be %s "%s".', $leftField, self::OPERATOR_LABELS[$operator], $rightLabel), fields: $fields, validator: self::NAME, details: ['operator' => $operator, 'right' => $rightLabel]);
        }
    }

    private static function compare(mixed $left, mixed $right, string $leftLabel, string $rightLabel): int
    {
        return match (true) {
            (\is_int($left) || \is_float($left)) && (\is_int($right) || \is_float($right)) => $left <=> $right,
            $left instanceof \DateTimeInterface && $right instanceof \DateTimeInterface => $left <=> $right,
            \is_string($left) && \is_string($right) => strcmp($left, $right) <=> 0,
            default => throw new \LogicException(sprintf('The values "%s" (%s) and "%s" (%s) cannot be compared.', $leftLabel, get_debug_type($left), $rightLabel, get_debug_type($right))),
        };
    }
}
