<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Writer;

use Ang3\Component\ETL\Contract\ContextInterface;
use Ang3\Component\ETL\Contract\DatasetInterface;
use Ang3\Component\ETL\Contract\LifecycleAwareWriterInterface;
use Ang3\Component\ETL\Result\EtlReport;
use Ang3\Component\ETL\Result\ProcessedRow;
use Webmozart\Assert\Assert;

/**
 * Base writer buffering the rows and flushing them by batches (e.g. multi-row inserts into a staging table).
 *
 * The memory used is bounded by the batch size. The remaining rows are flushed when the run ends, even if it was
 * aborted (they were processed); override close() to change that. A failing flush is reported on the row which
 * triggered it.
 */
abstract class AbstractBatchWriter implements LifecycleAwareWriterInterface
{
    /**
     * @var list<ProcessedRow>
     */
    private array $buffer = [];

    public function __construct(private readonly int $batchSize = 500)
    {
        Assert::greaterThan($batchSize, 0, 'The batch size must be greater than 0.');
    }

    /**
     * Writes a batch of rows.
     *
     * @param list<ProcessedRow> $rows
     */
    abstract protected function flush(array $rows): void;

    public function open(DatasetInterface $dataset, array $options): void
    {
        $this->buffer = [];
    }

    public function write(ProcessedRow $row, ContextInterface $context): void
    {
        $this->buffer[] = $row;

        if (\count($this->buffer) >= $this->batchSize) {
            $this->flushBuffer();
        }
    }

    public function close(EtlReport $report): void
    {
        $this->flushBuffer();
    }

    /**
     * Number of rows waiting to be flushed.
     */
    protected function bufferedRows(): int
    {
        return \count($this->buffer);
    }

    private function flushBuffer(): void
    {
        if ([] === $this->buffer) {
            return;
        }

        $rows = $this->buffer;
        // Emptied first: a failing batch is not retried with the next one
        $this->buffer = [];
        $this->flush($rows);
    }
}
