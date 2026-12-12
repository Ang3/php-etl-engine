<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Observer;

use Ang3\Component\ETL\Result\EtlReport;
use Ang3\Component\ETL\Result\ProcessedRow;
use Webmozart\Assert\Assert;

/**
 * Calls a callback every N processed rows, then once at the end of the run (e.g. to update a progress bar or a
 * progress column in a database).
 */
final class ProgressObserver extends AbstractPipelineObserver
{
    /**
     * @param \Closure(EtlReport, bool): void $callback receives the report and whether the run is finished
     * @param int                             $interval number of rows between two calls
     */
    public function __construct(
        private readonly \Closure $callback,
        private readonly int $interval = 1000,
    ) {
        Assert::greaterThan($interval, 0, 'The progress interval must be greater than 0.');
    }

    public function onRowProcessed(ProcessedRow $row, EtlReport $report): void
    {
        if (0 === $report->processedRows() % $this->interval) {
            ($this->callback)($report, false);
        }
    }

    public function onFinish(EtlReport $report): void
    {
        ($this->callback)($report, true);
    }
}
