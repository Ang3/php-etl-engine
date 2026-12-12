<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Structure;

/**
 * Result of the validation of the structure of the data: the violations and the column used by each field.
 */
final readonly class StructureReport
{
    /**
     * @param list<StructureViolation> $violations
     * @param array<string, string>    $mapping    field reference => column used
     */
    public function __construct(
        public array $violations = [],
        public array $mapping = [],
    ) {
    }

    /**
     * @return list<StructureViolation>
     */
    public function errors(): array
    {
        return array_values(array_filter($this->violations, static fn (StructureViolation $violation): bool => $violation->isError()));
    }

    /**
     * @return list<StructureViolation>
     */
    public function warnings(): array
    {
        return array_values(array_filter($this->violations, static fn (StructureViolation $violation): bool => !$violation->isError()));
    }

    public function hasErrors(): bool
    {
        return [] !== $this->errors();
    }

    public function isValid(): bool
    {
        return !$this->hasErrors();
    }

    /**
     * The column used by a field, null when none is found.
     */
    public function columnOf(string $field): ?string
    {
        return $this->mapping[$field] ?? null;
    }
}
