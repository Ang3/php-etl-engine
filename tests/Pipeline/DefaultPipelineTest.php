<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Tests\Pipeline;

use Ang3\Component\ETL\Contract\ContextInterface;
use Ang3\Component\ETL\Contract\DatasetInterface;
use Ang3\Component\ETL\Contract\Enum\ErrorStage;
use Ang3\Component\ETL\Contract\Enum\ErrorType;
use Ang3\Component\ETL\Contract\Enum\EtlErrorCode;
use Ang3\Component\ETL\Metadata\ComponentMetadata;
use Ang3\Component\ETL\Metadata\FieldMetadata;
use Ang3\Component\ETL\Metadata\FieldTargetMetadata;
use Ang3\Component\ETL\Metadata\IndexedRowMetadata;
use Ang3\Component\ETL\Pipeline\DefaultPipeline;
use Ang3\Component\ETL\Pipeline\PipelineBuilder;
use Ang3\Component\ETL\Tests\Fixtures\ArrayDataset;
use Ang3\Component\ETL\Tests\Fixtures\CallableFieldTransformer;
use Ang3\Component\ETL\Tests\Fixtures\RecordingWriter;
use PHPUnit\Framework\TestCase;

final class DefaultPipelineTest extends TestCase
{
    public function testAllValidRowsAreWrittenAndCounted(): void
    {
        $writer = new RecordingWriter();
        $dataset = $this->makeDataset([
            new IndexedRowMetadata(['a' => 'ok'], 0),
            new IndexedRowMetadata(['a' => 'ok'], 1),
        ]);

        $report = $this->makePipeline($writer)->process($dataset);

        self::assertSame(2, $report->processedRows());
        self::assertSame(2, $report->validRows());
        self::assertSame(0, $report->invalidRows());
        self::assertSame(2, $report->writtenRows());
        self::assertSame(0, $report->errorCount());
        self::assertFalse($report->hasFatalError());
        self::assertCount(2, $writer->written);
        self::assertSame('ok', $writer->written[0]->output->get('a'));
    }

    public function testFieldErrorsAreCollectedPerRowAndTheRowIsStillWritten(): void
    {
        $writer = new RecordingWriter();
        $dataset = $this->makeDataset([new IndexedRowMetadata(['a' => 'boom', 'b' => 'boom'], 0)], fieldCount: 2);

        $report = $this->makePipeline($writer)->process($dataset);

        self::assertSame(1, $report->processedRows());
        self::assertSame(0, $report->validRows());
        self::assertSame(1, $report->invalidRows());
        self::assertSame(1, $report->writtenRows());
        self::assertSame(2, $report->errorCount());
        self::assertCount(2, $report->sampleErrors());

        foreach ($report->sampleErrors() as $error) {
            // The transformer exception is wrapped by DefaultFieldProcessor, which reports its own precise stage
            self::assertSame(ErrorStage::FieldTransformation, $error->stage);
        }

        self::assertCount(1, $writer->written);
        self::assertTrue($writer->written[0]->isInvalid());
        self::assertCount(2, $writer->written[0]->errors);
    }

    public function testRunOptionsAreExposedToTheComponents(): void
    {
        $writer = new RecordingWriter();

        $this->makePipeline($writer)->process($this->makeDataset([new IndexedRowMetadata(['a' => 'ok'], 0)]), ['locale' => 'fr']);

        self::assertSame(['locale' => 'fr'], $writer->contexts[0]->options());
    }

    public function testWriterFailureIsRecordedAndProcessingContinuesByDefault(): void
    {
        $dataset = $this->makeDataset([
            new IndexedRowMetadata(['a' => 'ok'], 0),
            new IndexedRowMetadata(['a' => 'ok'], 1),
        ]);

        $report = $this->makePipeline(new RecordingWriter(failing: true))->process($dataset);

        self::assertSame(2, $report->processedRows());
        self::assertSame(0, $report->writtenRows());
        self::assertSame(2, $report->errorCount());
        self::assertFalse($report->hasFatalError());

        foreach ($report->sampleErrors() as $error) {
            self::assertSame(ErrorStage::Writing, $error->stage);
        }
    }

    public function testWriterFailureStopsThePipelineWhenRequested(): void
    {
        $dataset = $this->makeDataset([
            new IndexedRowMetadata(['a' => 'ok'], 0),
            new IndexedRowMetadata(['a' => 'ok'], 1),
        ]);

        $report = $this->makePipeline(new RecordingWriter(failing: true), stopOnWriteError: true)->process($dataset);

        self::assertSame(1, $report->processedRows());
        self::assertTrue($report->hasFatalError());
        self::assertSame(ErrorStage::Writing, $report->fatalError()?->stage);
    }

    public function testDatasetRowIterationFailureIsFatal(): void
    {
        $writer = new RecordingWriter();
        $dataset = new class implements DatasetInterface {
            public function getDefinition(): \Ang3\Component\ETL\Definition\Definition
            {
                return new \Ang3\Component\ETL\Definition\Definition([]);
            }

            public function getRows(): iterable
            {
                throw new \RuntimeException('dataset is broken');
            }
        };

        $report = $this->makePipeline($writer)->process($dataset);

        self::assertSame(0, $report->processedRows());
        self::assertTrue($report->hasFatalError());
        self::assertSame(ErrorStage::Pipeline, $report->fatalError()?->stage);
        self::assertSame([], $writer->written);
    }

    public function testDatasetFieldsFailureIsFatal(): void
    {
        $dataset = new class implements DatasetInterface {
            public function getDefinition(): \Ang3\Component\ETL\Definition\Definition
            {
                throw new \RuntimeException('fields are broken');
            }

            public function getRows(): iterable
            {
                return [];
            }
        };

        $report = $this->makePipeline(new RecordingWriter())->process($dataset);

        self::assertSame(0, $report->processedRows());
        self::assertTrue($report->hasFatalError());
        self::assertSame(ErrorStage::Pipeline, $report->fatalError()?->stage);
    }

    public function testInvalidConfigurationIsFatalBeforeTheFirstRow(): void
    {
        $writer = new RecordingWriter();
        $dataset = new ArrayDataset(
            [new FieldMetadata('a', steps: [new ComponentMetadata('missing')])],
            [new IndexedRowMetadata(['a' => 'ok'], 0)],
        );

        $report = $this->makePipeline($writer)->process($dataset);

        self::assertSame(0, $report->processedRows());
        self::assertSame([], $writer->written);
        self::assertTrue($report->hasFatalError());
        self::assertSame(ErrorStage::Configuration, $report->fatalError()?->stage);
        self::assertSame(EtlErrorCode::InvalidConfiguration, $report->fatalError()?->errorCode);
        self::assertSame(ErrorType::Technical, $report->fatalError()?->type);
        self::assertCount(1, $report->configurationViolations());
        self::assertSame('fields[0].steps[0].name', $report->configurationViolations()[0]->path);
    }

    public function testRowsAreStreamed(): void
    {
        $consumed = 0;
        $rows = (static function () use (&$consumed): \Generator {
            for ($index = 0; $index < 3; ++$index) {
                ++$consumed;

                yield new IndexedRowMetadata(['a' => 'ok'], $index);
            }
        })();
        $writer = new class($consumed) extends RecordingWriter {
            /**
             * @var list<int>
             */
            public array $consumedAtWrite = [];

            public function __construct(private int &$consumed)
            {
                parent::__construct();
            }

            public function write(\Ang3\Component\ETL\Result\ProcessedRow $row, ContextInterface $context): void
            {
                $this->consumedAtWrite[] = $this->consumed;
            }
        };

        $this->makePipeline($writer)->process(new ArrayDataset([new FieldMetadata('a')], $rows));

        // Each row is written before the next one is read from the source
        self::assertSame([1, 2, 3], $writer->consumedAtWrite);
    }

    private function makePipeline(RecordingWriter $writer, bool $stopOnWriteError = false): DefaultPipeline
    {
        return PipelineBuilder::create()
            ->writer($writer)
            ->addTransformer(new CallableFieldTransformer('explode_on_boom', static function (mixed $value): mixed {
                if ('boom' === $value) {
                    throw new \RuntimeException('transform boom');
                }

                return $value;
            }))
            ->stopOnWriteError($stopOnWriteError)
            ->build()
        ;
    }

    /**
     * @param list<IndexedRowMetadata> $rows
     */
    private function makeDataset(array $rows, int $fieldCount = 1): ArrayDataset
    {
        $fields = [];

        foreach (\array_slice(['a', 'b', 'c'], 0, $fieldCount) as $reference) {
            $fields[] = new FieldMetadata($reference, target: new FieldTargetMetadata('x', $reference), steps: [new ComponentMetadata('explode_on_boom')]);
        }

        return new ArrayDataset($fields, $rows);
    }
}
