<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Structure;

/**
 * One problem found in the structure of the data: a missing, ambiguous, unknown, duplicate or empty column.
 */
final readonly class StructureViolation
{
    /**
     * @param string|null  $field      reference of the field involved
     * @param string|null  $column     column involved
     * @param list<string> $columns    columns involved, for the ambiguous and multiple candidates violations
     * @param string|null  $suggestion closest available column, for the missing columns
     */
    public function __construct(
        public StructureViolationType $type,
        public Severity $severity,
        public string $message,
        public ?string $field = null,
        public ?string $column = null,
        public array $columns = [],
        public ?string $suggestion = null,
    ) {
    }

    public function isError(): bool
    {
        return Severity::Error === $this->severity;
    }
}
