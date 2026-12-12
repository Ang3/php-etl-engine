<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Structure;

use Ang3\Component\ETL\Column\ColumnMatcher;
use Ang3\Component\ETL\Contract\StructureValidatorInterface;
use Ang3\Component\ETL\Definition\Definition;

/**
 * Checks the columns of the data against the fields, with the same matching rules as NormalizingColumnResolver.
 *
 * - error: a required field without column, an ambiguous column, a duplicate column used by a field;
 * - warning: an optional field without column (its default value is used), a source matching several columns, a column
 *   used by no field (an error with "unknownColumnsAsErrors"), a duplicate or empty column name.
 *
 * Fields without source are looked up by their reference, but never reported as missing: they may be computed.
 * Missing columns come with a suggestion: the closest unused column.
 */
final readonly class DefaultStructureValidator implements StructureValidatorInterface
{
    public function __construct(
        private ColumnMatcher $matcher = new ColumnMatcher(),
        private bool $unknownColumnsAsErrors = false,
    ) {
    }

    public function validate(Definition $definition, array $columns): StructureReport
    {
        $violations = [];
        $duplicates = [];
        $available = [];

        foreach (array_count_values(array_map('strval', $columns)) as $column => $count) {
            $column = (string) $column;

            if ('' === $this->matcher->normalize($column)) {
                $violations[] = new StructureViolation(StructureViolationType::EmptyColumn, Severity::Warning, 'A column has no name.', column: $column);

                continue;
            }

            if ($count > 1) {
                $duplicates[$column] = true;
            }

            $available[$column] = true;
        }

        $exists = static fn (string $column): bool => isset($available[$column]);
        $index = $this->matcher->index(array_keys($available));
        $mapping = [];
        $used = [];
        $missing = [];

        foreach ($definition->fields as $field) {
            $candidates = $field->source?->candidates() ?? [$field->reference];
            $lookup = $this->matcher->lookup($candidates, $exists, $index);

            foreach ($lookup->found as $column) {
                $used[$column] = true;
            }

            if ($lookup->isAmbiguous()) {
                $violations[] = new StructureViolation(
                    StructureViolationType::AmbiguousColumn,
                    Severity::Error,
                    sprintf('The field "%s" matches several columns: "%s".', $field->reference, implode('", "', $lookup->ambiguous)),
                    field: $field->reference,
                    columns: $lookup->ambiguous,
                );

                continue;
            }

            if (null === $lookup->column) {
                if (null !== $field->source) {
                    $missing[] = $field;
                }

                continue;
            }

            $mapping[$field->reference] = $lookup->column;

            if (isset($duplicates[$lookup->column])) {
                $violations[] = new StructureViolation(
                    StructureViolationType::DuplicateColumn,
                    Severity::Error,
                    sprintf('The column "%s" of the field "%s" appears several times.', $lookup->column, $field->reference),
                    field: $field->reference,
                    column: $lookup->column,
                );
            }

            if (\count($lookup->found) > 1) {
                $violations[] = new StructureViolation(
                    StructureViolationType::MultipleCandidateColumns,
                    Severity::Warning,
                    sprintf('The field "%s" matches the columns "%s": "%s" is used.', $field->reference, implode('", "', $lookup->found), $lookup->column),
                    field: $field->reference,
                    column: $lookup->column,
                    columns: $lookup->found,
                );
            }
        }

        $unused = array_values(array_filter(array_keys($available), static fn (string $column): bool => !isset($used[$column])));

        foreach ($missing as $field) {
            $suggestion = $this->suggest($field->source?->candidates() ?? [], $unused);
            $required = true === $field->source?->required;

            $violations[] = new StructureViolation(
                $required ? StructureViolationType::MissingRequiredColumn : StructureViolationType::MissingColumn,
                $required ? Severity::Error : Severity::Warning,
                sprintf(
                    'No column found for the field "%s" (expected "%s").%s',
                    $field->reference,
                    implode('", "', $field->source?->candidates() ?? []),
                    null === $suggestion ? '' : sprintf(' Did you mean "%s"?', $suggestion),
                ),
                field: $field->reference,
                columns: $field->source?->candidates() ?? [],
                suggestion: $suggestion,
            );
        }

        foreach ($unused as $column) {
            $violations[] = new StructureViolation(
                StructureViolationType::UnknownColumn,
                $this->unknownColumnsAsErrors ? Severity::Error : Severity::Warning,
                sprintf('The column "%s" is used by no field.', $column),
                column: $column,
            );
        }

        foreach (array_keys($duplicates) as $column) {
            if (!\in_array($column, $mapping, true)) {
                $violations[] = new StructureViolation(StructureViolationType::DuplicateColumn, Severity::Warning, sprintf('The column "%s" appears several times.', $column), column: $column);
            }
        }

        return new StructureReport($violations, $mapping);
    }

    /**
     * The unused column closest to one of the candidates, when close enough to be a likely typo or variation.
     *
     * @param list<string> $candidates
     * @param list<string> $columns
     */
    private function suggest(array $candidates, array $columns): ?string
    {
        $best = null;
        $bestDistance = \PHP_INT_MAX;

        foreach ($candidates as $candidate) {
            $normalizedCandidate = $this->matcher->normalize($candidate);
            $length = \function_exists('mb_strlen') ? mb_strlen($normalizedCandidate) : \strlen($normalizedCandidate);
            $threshold = max(2, (int) floor($length * 0.3));

            foreach ($columns as $column) {
                $normalizedColumn = $this->matcher->normalize($column);

                if (\strlen($normalizedCandidate) > 255 || \strlen($normalizedColumn) > 255) {
                    continue;
                }

                $distance = levenshtein($normalizedCandidate, $normalizedColumn);

                if ($distance <= $threshold && $distance < $bestDistance) {
                    $best = $column;
                    $bestDistance = $distance;
                }
            }
        }

        return $best;
    }
}
