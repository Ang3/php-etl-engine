<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Tests\Result;

use Ang3\Component\ETL\Configuration\ConfigurationViolation;
use Ang3\Component\ETL\Configuration\ConfigurationViolationCode;
use Ang3\Component\ETL\Contract\Enum\ErrorStage;
use Ang3\Component\ETL\Contract\Enum\ErrorType;
use Ang3\Component\ETL\Contract\Enum\EtlErrorCode;
use Ang3\Component\ETL\Error\EtlError;
use Ang3\Component\ETL\Metadata\FieldMetadata;
use Ang3\Component\ETL\Result\EtlReport;
use Ang3\Component\ETL\Result\SkipReason;
use PHPUnit\Framework\TestCase;

final class EtlReportTest extends TestCase
{
    public function testInitialState(): void
    {
        $report = new EtlReport();

        self::assertSame(0, $report->processedRows());
        self::assertSame(0, $report->validRows());
        self::assertSame(0, $report->invalidRows());
        self::assertSame(0, $report->writtenRows());
        self::assertSame(0, $report->errorCount());
        self::assertFalse($report->hasErrors());
        self::assertFalse($report->hasFatalError());
        self::assertNull($report->fatalError());
        self::assertSame([], $report->sampleErrors());
        self::assertSame([], $report->configurationViolations());
    }

    public function testConfigurationViolations(): void
    {
        $report = new EtlReport();
        $violations = [new ConfigurationViolation('fields[0].reference', ConfigurationViolationCode::DuplicateReference, 'Duplicate.')];

        $report->setConfigurationViolations($violations);

        self::assertSame($violations, $report->configurationViolations());
    }

    public function testCounters(): void
    {
        $report = new EtlReport();

        $report->incrementProcessedRows();
        $report->incrementProcessedRows();
        $report->incrementValidRows();
        $report->incrementInvalidRows();
        $report->incrementWrittenRows();

        self::assertSame(2, $report->processedRows());
        self::assertSame(1, $report->validRows());
        self::assertSame(1, $report->invalidRows());
        self::assertSame(1, $report->writtenRows());
    }

    public function testAddErrorIncrementsCountAndSamples(): void
    {
        $report = new EtlReport();
        $error = $this->makeError();

        $report->addError($error);

        self::assertSame(1, $report->errorCount());
        self::assertTrue($report->hasErrors());
        self::assertSame([$error], $report->sampleErrors());
    }

    public function testSampleErrorsAreCappedButTheCountIsNot(): void
    {
        $report = new EtlReport(maxSampleErrors: 2);

        $report->addError($this->makeError());
        $report->addError($this->makeError());
        $report->addError($this->makeError());

        self::assertSame(3, $report->errorCount());
        self::assertCount(2, $report->sampleErrors());
    }

    public function testMarkFatalSetsTheFatalErrorAndCountsAsAnError(): void
    {
        $report = new EtlReport();
        $error = $this->makeError();

        $report->markFatal($error);

        self::assertTrue($report->hasFatalError());
        self::assertSame($error, $report->fatalError());
        self::assertSame(1, $report->errorCount());
        self::assertSame([$error], $report->sampleErrors());
    }

    public function testErrorCounters(): void
    {
        $report = new EtlReport();
        $report->addError($this->makeError(EtlErrorCode::InvalidDate, ErrorType::Validation, ErrorStage::FieldTransformation, 'ordered_at'));
        $report->addError($this->makeError(EtlErrorCode::InvalidDate, ErrorType::Validation, ErrorStage::FieldTransformation, 'due_at', 'bad_date'));
        $report->addError($this->makeError(EtlErrorCode::InvalidNumber, ErrorType::Validation, ErrorStage::FieldTransformation, 'ordered_at'));
        $report->addError($this->makeError());

        self::assertSame(['invalid_date' => 2, 'invalid_number' => 1, 'unexpected_error' => 1], $report->errorCountsByCode());
        self::assertSame(['bad_date' => 1], $report->errorCountsByAppCode());
        self::assertSame(['ordered_at' => 2, 'due_at' => 1], $report->errorCountsByField());
        self::assertSame(['field_transformation' => 3, 'pipeline' => 1], $report->errorCountsByStage());
        self::assertSame(['validation' => 3, 'technical' => 1], $report->errorCountsByType());
    }

    public function testRowCountersByCodeAndReason(): void
    {
        $report = new EtlReport();
        $report->incrementInvalidRows([$this->makeError(EtlErrorCode::InvalidDate), $this->makeError(EtlErrorCode::InvalidDate), $this->makeError(EtlErrorCode::InvalidNumber)]);
        $report->incrementInvalidRows([$this->makeError(EtlErrorCode::InvalidDate)]);
        $report->incrementSkippedRows(new SkipReason('blank_row', 'Blank.'));
        $report->incrementSkippedRows(new SkipReason('blank_row', 'Blank.'));
        $report->incrementSkippedRows();

        self::assertSame(2, $report->invalidRows());
        self::assertSame(['invalid_date' => 2, 'invalid_number' => 1], $report->invalidRowCountsByCode());
        self::assertSame(3, $report->skippedRows());
        self::assertSame(['blank_row' => 2], $report->skippedRowCountsByReason());
    }

    public function testInvalidRatioIgnoresSkippedRows(): void
    {
        $report = new EtlReport();
        self::assertSame(0.0, $report->invalidRatio());

        $report->incrementValidRows();
        $report->incrementValidRows();
        $report->incrementValidRows();
        $report->incrementInvalidRows();
        $report->incrementSkippedRows();

        self::assertSame(0.25, $report->invalidRatio());
    }

    public function testDuration(): void
    {
        $report = new EtlReport();
        self::assertNull($report->duration());

        $report->markStarted(new \DateTimeImmutable('2024-01-15 10:00:00.250000'));
        $report->markFinished(new \DateTimeImmutable('2024-01-15 10:00:02.750000'));

        self::assertSame('2024-01-15 10:00:00', $report->startedAt()?->format('Y-m-d H:i:s'));
        self::assertSame('2024-01-15 10:00:02', $report->finishedAt()?->format('Y-m-d H:i:s'));
        self::assertEqualsWithDelta(2.5, $report->duration(), 0.0001);
    }

    private function makeError(
        EtlErrorCode $code = EtlErrorCode::UnexpectedError,
        ErrorType $type = ErrorType::Technical,
        ErrorStage $stage = ErrorStage::Pipeline,
        ?string $field = null,
        ?string $appCode = null,
    ): EtlError {
        return new EtlError(
            errorCode: $code,
            type: $type,
            stage: $stage,
            message: 'boom',
            appCode: $appCode,
            field: null === $field ? null : new FieldMetadata($field),
        );
    }
}
