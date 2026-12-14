<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Validator\Generic;

/**
 * Operator of the comparison of two values.
 */
enum ComparisonOperator: string
{
    case LowerThan = 'lt';
    case LowerThanOrEqual = 'lte';
    case GreaterThan = 'gt';
    case GreaterThanOrEqual = 'gte';
    case Equal = 'eq';
    case NotEqual = 'neq';

    /**
     * The mathematical sign, for the messages.
     */
    public function sign(): string
    {
        return match ($this) {
            self::LowerThan => '<',
            self::LowerThanOrEqual => '<=',
            self::GreaterThan => '>',
            self::GreaterThanOrEqual => '>=',
            self::Equal => '=',
            self::NotEqual => '!=',
        };
    }

    /**
     * Whether the result of a comparison (-1, 0 or 1) satisfies the operator.
     */
    public function accepts(int $comparison): bool
    {
        return match ($this) {
            self::LowerThan => $comparison < 0,
            self::LowerThanOrEqual => $comparison <= 0,
            self::GreaterThan => $comparison > 0,
            self::GreaterThanOrEqual => $comparison >= 0,
            self::Equal => 0 === $comparison,
            self::NotEqual => 0 !== $comparison,
        };
    }
}
