<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Column;

/**
 * Result of the search of a field's column among the available columns.
 */
final readonly class ColumnLookup
{
    /**
     * @param string|null  $column    the column used, null when none is found or when it is ambiguous
     * @param list<string> $ambiguous the columns matching the same candidate once normalized, when the field is ambiguous
     * @param list<string> $found     every column found, through any candidate (several: the source matches several columns)
     */
    public function __construct(
        public ?string $column = null,
        public array $ambiguous = [],
        public array $found = [],
    ) {
    }

    public function isAmbiguous(): bool
    {
        return [] !== $this->ambiguous;
    }
}
