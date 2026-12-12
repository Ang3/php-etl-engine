<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Tests\Structure;

use Ang3\Component\ETL\Definition\Definition;
use Ang3\Component\ETL\Metadata\FieldMetadata;
use Ang3\Component\ETL\Metadata\FieldSourceMetadata;
use Ang3\Component\ETL\Structure\DefaultStructureValidator;
use Ang3\Component\ETL\Structure\Severity;
use Ang3\Component\ETL\Structure\StructureReport;
use Ang3\Component\ETL\Structure\StructureViolation;
use Ang3\Component\ETL\Structure\StructureViolationType;
use PHPUnit\Framework\TestCase;

final class DefaultStructureValidatorTest extends TestCase
{
    public function testValidStructure(): void
    {
        $report = $this->validate([
            new FieldMetadata('reference', source: new FieldSourceMetadata('Order ID', required: true)),
            new FieldMetadata('total', source: new FieldSourceMetadata('Total')),
            new FieldMetadata('label'),
        ], [' order id', 'TOTAL']);

        self::assertTrue($report->isValid());
        self::assertSame([], $report->violations);
        self::assertSame(['reference' => ' order id', 'total' => 'TOTAL'], $report->mapping);
        self::assertSame('TOTAL', $report->columnOf('total'));
        self::assertNull($report->columnOf('label'));
    }

    public function testEveryKindOfViolation(): void
    {
        $report = $this->validate([
            new FieldMetadata('reference', source: new FieldSourceMetadata('Order ID', required: true)),
            new FieldMetadata('email', source: new FieldSourceMetadata('Email')),
            new FieldMetadata('name', source: new FieldSourceMetadata('Name')),
            new FieldMetadata('total', source: new FieldSourceMetadata('Total', ['Amount'])),
            new FieldMetadata('city', source: new FieldSourceMetadata('City')),
            new FieldMetadata('computed'),
        ], ['Ordr ID', 'NAME', 'name', 'Total', 'amount', 'City', 'City', '', 'Comment', 'Comment']);

        self::assertSame(
            [
                ['empty_column', 'warning', null, ''],
                ['ambiguous_column', 'error', 'name', null],
                ['multiple_candidate_columns', 'warning', 'total', 'Total'],
                ['duplicate_column', 'error', 'city', 'City'],
                ['missing_required_column', 'error', 'reference', null],
                ['missing_column', 'warning', 'email', null],
                ['unknown_column', 'warning', null, 'Ordr ID'],
                ['unknown_column', 'warning', null, 'Comment'],
                ['duplicate_column', 'warning', null, 'Comment'],
            ],
            array_map(
                static fn (StructureViolation $violation): array => [$violation->type->value, $violation->severity->value, $violation->field, $violation->column],
                $report->violations,
            ),
        );

        self::assertTrue($report->hasErrors());
        self::assertCount(3, $report->errors());
        self::assertCount(6, $report->warnings());
    }

    public function testMissingColumnsComeWithASuggestion(): void
    {
        $report = $this->validate([new FieldMetadata('reference', source: new FieldSourceMetadata('Order ID', required: true))], ['Ordr ID', 'Comment']);

        $violation = $report->errors()[0];
        self::assertSame(StructureViolationType::MissingRequiredColumn, $violation->type);
        self::assertSame('Ordr ID', $violation->suggestion);
        self::assertSame(['Order ID'], $violation->columns);
        self::assertSame('No column found for the field "reference" (expected "Order ID"). Did you mean "Ordr ID"?', $violation->message);
    }

    public function testFarColumnsAreNotSuggested(): void
    {
        $report = $this->validate([new FieldMetadata('reference', source: new FieldSourceMetadata('Order ID', required: true))], ['Comment']);

        self::assertNull($report->errors()[0]->suggestion);
    }

    public function testUnknownColumnsCanBeErrors(): void
    {
        $report = (new DefaultStructureValidator(unknownColumnsAsErrors: true))->validate(new Definition([new FieldMetadata('a')]), ['a', 'b']);

        self::assertSame(StructureViolationType::UnknownColumn, $report->errors()[0]->type);
        self::assertSame(Severity::Error, $report->errors()[0]->severity);
    }

    /**
     * @param list<FieldMetadata> $fields
     * @param list<string>        $columns
     */
    private function validate(array $fields, array $columns): StructureReport
    {
        return (new DefaultStructureValidator())->validate(new Definition($fields), $columns);
    }
}
