<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Contract;

use Ang3\Component\ETL\Result\EtlReport;
use Ang3\Component\ETL\Result\ProcessedRow;

/**
 * Follows a run without taking part in it, e.g. to report its progress.
 *
 * An observer failure never compromises the run: it is reported as a technical error (stage "observer") and the run
 * goes on. Extend AbstractPipelineObserver to implement only the needed methods.
 */
interface PipelineObserverInterface
{
    /**
     * Called first, before the configuration validation.
     *
     * @param array<string, mixed> $options options of the run
     */
    public function onStart(DatasetInterface $dataset, array $options): void;

    /**
     * Called after each row was handed to the writer (whether the writer succeeded or not).
     */
    public function onRowProcessed(ProcessedRow $row, EtlReport $report): void;

    /**
     * Called last, whatever happened (after the writer was closed).
     */
    public function onFinish(EtlReport $report): void;
}
