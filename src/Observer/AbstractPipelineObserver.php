<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Observer;

use Ang3\Component\ETL\Contract\DatasetInterface;
use Ang3\Component\ETL\Contract\PipelineObserverInterface;
use Ang3\Component\ETL\Result\EtlReport;
use Ang3\Component\ETL\Result\ProcessedRow;

/**
 * Base observer doing nothing: override only the methods you need.
 */
abstract class AbstractPipelineObserver implements PipelineObserverInterface
{
    public function onStart(DatasetInterface $dataset, array $options): void
    {
    }

    public function onRowProcessed(ProcessedRow $row, EtlReport $report): void
    {
    }

    public function onFinish(EtlReport $report): void
    {
    }
}
