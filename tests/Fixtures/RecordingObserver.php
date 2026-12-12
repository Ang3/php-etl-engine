<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Tests\Fixtures;

use Ang3\Component\ETL\Contract\DatasetInterface;
use Ang3\Component\ETL\Contract\PipelineObserverInterface;
use Ang3\Component\ETL\Result\EtlReport;
use Ang3\Component\ETL\Result\ProcessedRow;

final class RecordingObserver implements PipelineObserverInterface
{
    /**
     * @param list<string> $log shared log of the events, to check the order of the calls
     */
    public function __construct(
        public array &$log,
        private readonly bool $failing = false,
    ) {
    }

    public function onStart(DatasetInterface $dataset, array $options): void
    {
        $this->log[] = 'observer.start';
        $this->fail();
    }

    public function onRowProcessed(ProcessedRow $row, EtlReport $report): void
    {
        $this->log[] = sprintf('observer.row#%d(%d processed)', $row->rowIndex, $report->processedRows());
        $this->fail();
    }

    public function onFinish(EtlReport $report): void
    {
        $this->log[] = 'observer.finish';
        $this->fail();
    }

    private function fail(): void
    {
        if ($this->failing) {
            throw new \RuntimeException('The observer failed.');
        }
    }
}
