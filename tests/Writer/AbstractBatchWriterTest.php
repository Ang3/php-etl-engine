<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Tests\Writer;

use Ang3\Component\ETL\Contract\Enum\ErrorStage;
use Ang3\Component\ETL\Dataset\Dataset;
use Ang3\Component\ETL\Metadata\FieldMetadata;
use Ang3\Component\ETL\Pipeline\PipelineBuilder;
use Ang3\Component\ETL\Result\ProcessedRow;
use Ang3\Component\ETL\Writer\AbstractBatchWriter;
use PHPUnit\Framework\TestCase;

final class AbstractBatchWriterTest extends TestCase
{
    public function testRowsAreFlushedByBatchesThenAtTheEnd(): void
    {
        $writer = $this->makeWriter(batchSize: 2);

        $report = PipelineBuilder::create()->writer($writer)->build()->process($this->makeDataset(5));

        self::assertFalse($report->hasFatalError());
        self::assertSame(5, $report->writtenRows());
        self::assertSame([[0, 1], [2, 3], [4]], $writer->batches);
        self::assertSame([2, 4, 5], $writer->bufferSizesAfterFlush);
    }

    public function testRemainingRowsAreFlushedWhenTheRunIsAborted(): void
    {
        $writer = $this->makeWriter(batchSize: 10);
        $rows = (static function (): \Generator {
            yield ['a' => 1];
            yield ['a' => 2];

            throw new \RuntimeException('The source is broken.');
        })();

        $report = PipelineBuilder::create()->writer($writer)->build()->process(Dataset::fromArrays([new FieldMetadata('a')], $rows));

        self::assertTrue($report->hasFatalError());
        self::assertSame([[0, 1]], $writer->batches);
    }

    public function testAFailingBatchIsReportedOnTheRowWhichTriggeredItAndNotRetried(): void
    {
        $writer = $this->makeWriter(batchSize: 2, failingBatch: 1);

        $report = PipelineBuilder::create()->writer($writer)->build()->process($this->makeDataset(3));

        self::assertFalse($report->hasFatalError());
        self::assertSame(2, $report->writtenRows());
        self::assertSame(1, $report->errorCount());
        self::assertSame(ErrorStage::Writing, $report->sampleErrors()[0]->stage);
        self::assertSame(1, $report->sampleErrors()[0]->rowIndex);
        self::assertSame([[2]], $writer->batches);
    }

    public function testBatchSizeMustBePositive(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->makeWriter(batchSize: 0);
    }

    private function makeWriter(int $batchSize, ?int $failingBatch = null): AbstractBatchWriter
    {
        return new class($batchSize, $failingBatch) extends AbstractBatchWriter {
            /**
             * @var list<list<int|null>>
             */
            public array $batches = [];

            /**
             * @var list<int>
             */
            public array $bufferSizesAfterFlush = [];

            private int $flushes = 0;
            private int $flushedRows = 0;

            public function __construct(int $batchSize, private readonly ?int $failingBatch)
            {
                parent::__construct($batchSize);
            }

            protected function flush(array $rows): void
            {
                ++$this->flushes;
                $this->flushedRows += \count($rows);
                $this->bufferSizesAfterFlush[] = $this->flushedRows + $this->bufferedRows();

                if ($this->flushes === $this->failingBatch) {
                    throw new \RuntimeException('The batch failed.');
                }

                $this->batches[] = array_map(static fn (ProcessedRow $row): ?int => $row->rowIndex, $rows);
            }
        };
    }

    private function makeDataset(int $count): Dataset
    {
        return Dataset::fromArrays([new FieldMetadata('a')], array_fill(0, $count, ['a' => 1]));
    }
}
