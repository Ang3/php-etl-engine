<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Tests\Pipeline;

use Ang3\Component\ETL\Configuration\ConfigurationViolation;
use Ang3\Component\ETL\Contract\ContextInterface;
use Ang3\Component\ETL\Contract\Enum\ErrorStage;
use Ang3\Component\ETL\Contract\Enum\ErrorType;
use Ang3\Component\ETL\Contract\Enum\EtlErrorCode;
use Ang3\Component\ETL\Contract\Enum\FilterPhase;
use Ang3\Component\ETL\Contract\Enum\RowStatus;
use Ang3\Component\ETL\Contract\RowFilterInterface;
use Ang3\Component\ETL\Dataset\Dataset;
use Ang3\Component\ETL\Definition\Definition;
use Ang3\Component\ETL\Metadata\ComponentMetadata;
use Ang3\Component\ETL\Metadata\FieldMetadata;
use Ang3\Component\ETL\Metadata\FieldSourceMetadata;
use Ang3\Component\ETL\Metadata\RowFilterMetadata;
use Ang3\Component\ETL\Options\OptionsSchema;
use Ang3\Component\ETL\Pipeline\PipelineBuilder;
use Ang3\Component\ETL\Result\EtlReport;
use Ang3\Component\ETL\Result\SkipReason;
use Ang3\Component\ETL\Tests\Fixtures\DecimalTransformer;
use Ang3\Component\ETL\Tests\Fixtures\RecordingWriter;
use PHPUnit\Framework\TestCase;

final class RowRulesTest extends TestCase
{
    private RecordingWriter $writer;

    protected function setUp(): void
    {
        $this->writer = new RecordingWriter();
    }

    public function testFiltersBeforeFieldsSkipRowsWithoutProcessingTheirFields(): void
    {
        $definition = new Definition(
            fields: [$this->amountField()],
            filters: [
                RowFilterMetadata::create('blank_row'),
                RowFilterMetadata::create('value', ['field' => 'Label', 'operator' => 'equals', 'value' => 'total', 'code' => 'total_line']),
            ],
        );

        $report = $this->process($definition, [
            ['Label' => 'Item', 'Amount' => '12,50'],
            ['Label' => '  ', 'Amount' => ''],
            ['Label' => 'TOTAL', 'Amount' => 'not a number'],
        ]);

        self::assertSame(3, $report->processedRows());
        self::assertSame(1, $report->validRows());
        self::assertSame(2, $report->skippedRows());
        self::assertSame(0, $report->invalidRows());
        self::assertSame(0, $report->errorCount());
        self::assertSame(3, $report->writtenRows());
        self::assertSame(['blank_row' => 1, 'total_line' => 1], $report->skippedRowCountsByReason());

        [$valid, $blank, $total] = $this->writer->written;
        self::assertSame(1250, $valid->output->get('amount'));
        self::assertTrue($blank->isSkipped());
        self::assertSame('blank_row', $blank->skipReason?->code);
        self::assertSame('blank_row', $blank->skipReason?->filter);
        self::assertSame([], $blank->output->all());
        self::assertSame(RowStatus::Skipped, $total->status);
        self::assertSame('total_line', $total->skipReason?->code);
        self::assertSame('value', $total->skipReason?->filter);
    }

    public function testFiltersAfterFieldsReadTheNormalizedValues(): void
    {
        $definition = new Definition(
            fields: [$this->amountField()],
            filters: [RowFilterMetadata::create('value', ['field' => 'amount', 'operator' => 'equals', 'value' => 0], FilterPhase::AfterFields)],
        );

        $report = $this->process($definition, [['Amount' => '0,00'], ['Amount' => '1,00'], ['Amount' => 'abc']]);

        self::assertSame(1, $report->skippedRows());
        self::assertSame(1, $report->validRows());
        // The after-fields filters do not run on rows with invalid fields
        self::assertSame(1, $report->invalidRows());
        self::assertSame(EtlErrorCode::InvalidNumber, $this->writer->written[2]->errors[0]->errorCode);
    }

    public function testValidatorsRunOnValidRowsAndCollectEveryBrokenRule(): void
    {
        $definition = new Definition(
            fields: [
                new FieldMetadata('type', source: new FieldSourceMetadata('Type')),
                new FieldMetadata('company', source: new FieldSourceMetadata('Company')),
                new FieldMetadata('email', source: new FieldSourceMetadata('Email')),
                new FieldMetadata('phone', source: new FieldSourceMetadata('Phone')),
                $this->amountField(),
            ],
            validators: [
                new ComponentMetadata('required', ['fields' => ['company'], 'when_field' => 'type', 'when_value' => 'company']),
                new ComponentMetadata('at_least_one', ['fields' => ['email', 'phone']]),
                new ComponentMetadata('compare', ['left' => 'amount', 'operator' => 'gt', 'value' => 0]),
            ],
        );

        $report = $this->process($definition, [
            ['Type' => 'person', 'Company' => '', 'Email' => 'a@example.com', 'Phone' => '', 'Amount' => '10'],
            ['Type' => 'Company', 'Company' => ' ', 'Email' => '', 'Phone' => '', 'Amount' => '-5'],
            ['Type' => 'company', 'Company' => 'ACME', 'Email' => '', 'Phone' => '', 'Amount' => 'abc'],
        ]);

        self::assertSame(1, $report->validRows());
        self::assertSame(2, $report->invalidRows());
        self::assertSame(['row_validation_failed' => 1, 'invalid_number' => 1], $report->invalidRowCountsByCode());
        self::assertSame(['row_validation_failed' => 3, 'invalid_number' => 1], $report->errorCountsByCode());
        self::assertSame(['amount' => 1], $report->errorCountsByField());
        self::assertSame(['row_validation' => 3, 'field_transformation' => 1], $report->errorCountsByStage());
        self::assertEqualsWithDelta(2 / 3, $report->invalidRatio(), 0.0001);
        self::assertNotNull($report->duration());

        $errors = $this->writer->written[1]->errors;
        self::assertCount(3, $errors);
        self::assertSame(['required', 'at_least_one', 'compare'], array_map(static fn ($error) => $error->errorParameters['validator'], $errors));

        foreach ($errors as $error) {
            self::assertSame(EtlErrorCode::RowValidationFailed, $error->errorCode);
            self::assertSame(ErrorStage::RowValidation, $error->stage);
            self::assertSame(ErrorType::Validation, $error->type);
        }

        // Validators do not run when a field is invalid
        self::assertCount(1, $this->writer->written[2]->errors);
        self::assertSame(EtlErrorCode::InvalidNumber, $this->writer->written[2]->errors[0]->errorCode);
    }

    public function testAFailingFilterMakesTheRowInvalid(): void
    {
        $failing = new class implements RowFilterInterface {
            public function name(): string
            {
                return 'failing';
            }

            public function optionsSchema(): OptionsSchema
            {
                return OptionsSchema::empty();
            }

            public function filter(array $options, ContextInterface $context): ?SkipReason
            {
                throw new \RuntimeException('The filter failed.');
            }
        };

        $report = PipelineBuilder::create()->writer($this->writer)->addTransformer(new DecimalTransformer())->addRowFilter($failing)->build()->process(
            Dataset::fromArrays(new Definition([$this->amountField()], [RowFilterMetadata::create('failing')]), [['Amount' => '1']]),
        );

        self::assertSame(1, $report->invalidRows());
        self::assertSame(ErrorStage::RowFiltering, $report->sampleErrors()[0]->stage);
        self::assertSame(ErrorType::Technical, $report->sampleErrors()[0]->type);
        self::assertSame([], $this->writer->written[0]->output->all());
    }

    public function testFiltersAndValidatorsAreValidatedBeforeTheFirstRow(): void
    {
        $definition = new Definition(
            fields: [$this->amountField()],
            filters: [RowFilterMetadata::create('missing'), RowFilterMetadata::create('value', ['operator' => 'equals'])],
            validators: [new ComponentMetadata('compare', ['left' => 'amount', 'operator' => 'between'])],
        );

        $report = $this->process($definition, [['Amount' => '1']]);

        self::assertSame(0, $report->processedRows());
        self::assertSame(
            ['filters[0].name', 'filters[1].options.field', 'validators[0].options.operator'],
            array_map(static fn (ConfigurationViolation $violation): string => $violation->path, $report->configurationViolations()),
        );
    }

    public function testDefinitionFiltersByPhase(): void
    {
        $before = RowFilterMetadata::create('blank_row');
        $after = RowFilterMetadata::create('value', ['field' => 'a'], FilterPhase::AfterFields);
        $definition = new Definition([], [$before, $after]);

        self::assertSame([$before], $definition->filtersOf(FilterPhase::BeforeFields));
        self::assertSame([$after], $definition->filtersOf(FilterPhase::AfterFields));
    }

    private function amountField(): FieldMetadata
    {
        return new FieldMetadata('amount', source: new FieldSourceMetadata('Amount'), steps: [
            new ComponentMetadata('decimal', ['decimal_separator' => ',', 'minor_units' => 2]),
        ]);
    }

    /**
     * @param list<array<string, mixed>> $rows
     */
    private function process(Definition $definition, array $rows): EtlReport
    {
        return PipelineBuilder::create()->writer($this->writer)->addTransformer(new DecimalTransformer())->build()->process(Dataset::fromArrays($definition, $rows));
    }
}
