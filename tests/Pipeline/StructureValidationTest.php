<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Tests\Pipeline;

use Ang3\Component\ETL\Column\ColumnNormalizer;
use Ang3\Component\ETL\Contract\Enum\ErrorStage;
use Ang3\Component\ETL\Contract\Enum\ErrorType;
use Ang3\Component\ETL\Contract\Enum\EtlErrorCode;
use Ang3\Component\ETL\Dataset\Dataset;
use Ang3\Component\ETL\Definition\Definition;
use Ang3\Component\ETL\Metadata\FieldMetadata;
use Ang3\Component\ETL\Metadata\FieldSourceMetadata;
use Ang3\Component\ETL\Pipeline\PipelineBuilder;
use Ang3\Component\ETL\Resolver\DefaultColumnResolver;
use Ang3\Component\ETL\Structure\StructureViolationType;
use Ang3\Component\ETL\Tests\Fixtures\RecordingLifecycleWriter;
use Ang3\Component\ETL\Tests\Fixtures\RecordingWriter;
use PHPUnit\Framework\TestCase;

final class StructureValidationTest extends TestCase
{
    public function testStructureErrorsAbortTheRunBeforeTheFirstRow(): void
    {
        $log = [];
        $writer = new RecordingLifecycleWriter($log);
        $dataset = Dataset::fromArrays($this->fields(), [['Ordr ID' => 'A-1']], columns: ['Ordr ID']);

        $report = PipelineBuilder::create()->writer($writer)->build()->process($dataset);

        self::assertSame(0, $report->processedRows());
        self::assertSame([], $log, 'The writer is not opened');
        self::assertSame(ErrorStage::Structure, $report->fatalError()?->stage);
        self::assertSame(EtlErrorCode::StructureViolation, $report->fatalError()?->errorCode);
        self::assertSame(ErrorType::Validation, $report->fatalError()?->type);
        self::assertStringContainsString('Did you mean "Ordr ID"?', (string) $report->fatalError()?->message);
        self::assertSame(StructureViolationType::MissingRequiredColumn, $report->structureReport()?->errors()[0]->type);
    }

    public function testWarningsDoNotBlockAndTheVariationsOfTheNamesAreRead(): void
    {
        $writer = new RecordingWriter();
        $dataset = Dataset::fromArrays($this->fields(), [[' ORDER ID ' => 'A-1', 'Comment' => 'x']], columns: [' ORDER ID ', 'Comment']);

        $report = PipelineBuilder::create()->writer($writer)->build()->process($dataset);

        self::assertFalse($report->hasFatalError());
        self::assertSame(1, $report->validRows());
        self::assertSame('A-1', $writer->written[0]->output->get('reference'));
        self::assertSame(['reference' => ' ORDER ID '], $report->structureReport()?->mapping);
        self::assertCount(1, $report->structureReport()?->warnings() ?? []);
        self::assertSame(StructureViolationType::UnknownColumn, $report->structureReport()?->warnings()[0]->type);
    }

    public function testStructureErrorsCanBeReportedWithoutAbortingTheRun(): void
    {
        $writer = new RecordingWriter();
        $dataset = Dataset::fromArrays($this->fields(), [['Other' => 'x']], columns: ['Other']);

        $report = PipelineBuilder::create()->writer($writer)->failOnStructureErrors(false)->build()->process($dataset);

        self::assertFalse($report->hasFatalError());
        self::assertTrue($report->structureReport()?->hasErrors());
        self::assertSame(1, $report->invalidRows());
        self::assertSame(EtlErrorCode::MissingRequiredField, $writer->written[0]->errors[0]->errorCode);
        self::assertSame(ErrorStage::FieldResolution, $writer->written[0]->errors[0]->stage);
    }

    public function testDatasetsWithoutColumnsAreNotValidated(): void
    {
        $report = PipelineBuilder::create()->writer(new RecordingWriter())->build()->process(Dataset::fromArrays($this->fields(), [['Order ID' => 'A-1']]));

        self::assertNull($report->structureReport());
        self::assertSame(1, $report->validRows());
    }

    public function testAmbiguousColumnsMakeTheRowsInvalid(): void
    {
        $writer = new RecordingWriter();
        $dataset = Dataset::fromArrays($this->fields(), [['ORDER ID' => 'A-1', 'order id' => 'A-2']]);

        $report = PipelineBuilder::create()->writer($writer)->build()->process($dataset);

        self::assertSame(1, $report->invalidRows());
        self::assertSame(EtlErrorCode::AmbiguousColumn, $writer->written[0]->errors[0]->errorCode);
    }

    public function testNormalizationCanBeConfiguredOrDisabled(): void
    {
        $writer = new RecordingWriter();
        $row = [['order_id' => 'A-1']];

        PipelineBuilder::create()->writer($writer)->columnNormalizer(new ColumnNormalizer(separatorsAsSpaces: true))->build()->process(Dataset::fromArrays($this->fields(), $row));
        PipelineBuilder::create()->writer($writer)->columnResolver(new DefaultColumnResolver())->build()->process(Dataset::fromArrays($this->fields(), [[' Order ID' => 'A-1']]));

        self::assertSame('A-1', $writer->written[0]->output->get('reference'));
        self::assertTrue($writer->written[1]->isInvalid());
    }

    public function testTheStructureValidatorIsUsableOnItsOwn(): void
    {
        $report = PipelineBuilder::create()->getStructureValidator()->validate(new Definition($this->fields()), ['order id']);

        self::assertTrue($report->isValid());
    }

    /**
     * @return list<FieldMetadata>
     */
    private function fields(): array
    {
        return [new FieldMetadata('reference', source: new FieldSourceMetadata('Order ID', required: true))];
    }
}
