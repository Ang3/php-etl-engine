<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Tests\Pipeline;

use Ang3\Component\ETL\Contract\ContextInterface;
use Ang3\Component\ETL\Contract\Enum\EtlErrorCode;
use Ang3\Component\ETL\Contract\Enum\RowStatus;
use Ang3\Component\ETL\Dataset\Dataset;
use Ang3\Component\ETL\Definition\Definition;
use Ang3\Component\ETL\Exception\InvalidFieldValueException;
use Ang3\Component\ETL\Metadata\ComponentMetadata;
use Ang3\Component\ETL\Metadata\FieldMetadata;
use Ang3\Component\ETL\Metadata\FieldSourceMetadata;
use Ang3\Component\ETL\Metadata\InvalidFieldPolicy;
use Ang3\Component\ETL\Pipeline\DefaultPipeline;
use Ang3\Component\ETL\Pipeline\PipelineBuilder;
use Ang3\Component\ETL\Result\EtlReport;
use Ang3\Component\ETL\Tests\Fixtures\CallableFieldTransformer;
use Ang3\Component\ETL\Tests\Fixtures\RecordingWriter;
use PHPUnit\Framework\TestCase;

final class InvalidFieldPolicyTest extends TestCase
{
    private RecordingWriter $writer;

    protected function setUp(): void
    {
        $this->writer = new RecordingWriter();
    }

    public function testErrorPolicyInvalidatesTheRowByDefault(): void
    {
        $report = $this->process(InvalidFieldPolicy::Error, [['Phone' => ' abc ']]);

        self::assertSame(1, $report->invalidRows());
        self::assertSame(1, $report->errorCount());
        self::assertSame(0, $report->warningCount());
        self::assertSame([], $this->writer->written[0]->warnings);
        self::assertSame(InvalidFieldPolicy::Error, (new FieldMetadata('phone'))->onInvalid);
    }

    public function testNullPolicyKeepsTheRowWithAWarning(): void
    {
        $report = $this->process(InvalidFieldPolicy::Null, [['Phone' => ' abc '], ['Phone' => '0601']]);
        $row = $this->writer->written[0];

        self::assertSame(2, $report->validRows());
        self::assertSame(0, $report->errorCount());
        self::assertSame(1, $report->warningCount());
        self::assertSame(1, $report->rowsWithWarnings());
        self::assertSame(['invalid_number' => 1], $report->warningCountsByCode());
        self::assertSame(['phone' => 1], $report->warningCountsByField());
        self::assertCount(1, $report->sampleWarnings());
        self::assertSame(RowStatus::Valid, $row->status);
        self::assertTrue($row->hasWarnings());
        self::assertSame(EtlErrorCode::InvalidNumber, $row->warnings[0]->errorCode);
        self::assertNull($row->output->get('phone'));
        self::assertSame('Ok', $row->output->get('name'), 'The following fields are processed');
        self::assertSame('0601', $this->writer->written[1]->output->get('phone'));
        self::assertFalse($this->writer->written[1]->hasWarnings());
    }

    public function testKeepPolicyKeepsTheValueGivenToTheFailingStep(): void
    {
        $report = $this->process(InvalidFieldPolicy::Keep, [['Phone' => ' abc ']]);

        self::assertSame(1, $report->validRows());
        self::assertSame(1, $report->warningCount());
        self::assertSame('abc', $this->writer->written[0]->output->get('phone'), 'Trimmed by the first step');
    }

    public function testSkipPolicySkipsTheRow(): void
    {
        $report = $this->process(InvalidFieldPolicy::Skip, [['Phone' => ' abc '], ['Phone' => '0601']]);
        $row = $this->writer->written[0];

        self::assertSame(1, $report->skippedRows());
        self::assertSame(1, $report->validRows());
        self::assertSame([DefaultPipeline::INVALID_FIELD_SKIP_REASON => 1], $report->skippedRowCountsByReason());
        self::assertSame(RowStatus::Skipped, $row->status);
        self::assertSame('phone', $row->skipReason?->parameters['field']);
        self::assertSame('invalid_number', $row->skipReason->parameters['code']);
        self::assertSame(1, $report->warningCount());
    }

    public function testAnErrorOfAnotherFieldWins(): void
    {
        $report = $this->process(InvalidFieldPolicy::Skip, [['Phone' => ' abc ', 'Name' => 'boom']]);
        $row = $this->writer->written[0];

        self::assertSame(1, $report->invalidRows());
        self::assertSame(0, $report->skippedRows());
        self::assertNull($row->skipReason);
        self::assertSame(0, $report->warningCount(), 'The warnings of an invalid row are not reported');
    }

    public function testTechnicalErrorsAlwaysInvalidateTheRow(): void
    {
        $report = $this->process(InvalidFieldPolicy::Null, [['Phone' => 'crash']]);

        self::assertSame(1, $report->invalidRows());
        self::assertSame(0, $report->warningCount());
    }

    /**
     * @param list<array<string, string>> $rows
     */
    private function process(InvalidFieldPolicy $policy, array $rows): EtlReport
    {
        $trim = new CallableFieldTransformer('trim', static fn (mixed $value): mixed => \is_string($value) ? trim($value) : $value);
        $phone = new CallableFieldTransformer('phone', static function (mixed $value, array $options, FieldMetadata $field, ContextInterface $context): mixed {
            if ('crash' === $value) {
                throw new \LogicException('A bug.');
            }

            if (!\is_string($value) || 1 !== preg_match('/^\d+$/', $value)) {
                throw new InvalidFieldValueException($field, $value, EtlErrorCode::InvalidNumber);
            }

            return $value;
        });
        $name = new CallableFieldTransformer('name', static function (mixed $value, array $options, FieldMetadata $field): mixed {
            if ('boom' === $value) {
                throw new InvalidFieldValueException($field, $value);
            }

            return $value ?? 'Ok';
        });
        $definition = new Definition([
            new FieldMetadata('phone', new FieldSourceMetadata('Phone'), steps: [new ComponentMetadata('trim'), new ComponentMetadata('phone')], onInvalid: $policy),
            new FieldMetadata('name', new FieldSourceMetadata('Name'), steps: [new ComponentMetadata('name')]),
        ]);

        return PipelineBuilder::create()->writer($this->writer)->addTransformer($trim)->addTransformer($phone)->addTransformer($name)->build()
            ->process(Dataset::fromArrays($definition, $rows));
    }
}
