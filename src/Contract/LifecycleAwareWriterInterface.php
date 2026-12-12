<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Contract;

use Ang3\Component\ETL\Result\EtlReport;

/**
 * A writer told when the run starts and ends, e.g. to open a connection, then flush its buffer.
 *
 * - open() is called once the configuration is valid, before the first row. If it fails, the run is aborted
 *   (fatal error) and close() is not called.
 * - close() is called once open() succeeded, always — even when the run is aborted. The report tells whether the run
 *   completed (EtlReport::hasFatalError()). If it fails, the run ends with a fatal error.
 */
interface LifecycleAwareWriterInterface extends WriterInterface
{
    /**
     * @param array<string, mixed> $options options of the run
     */
    public function open(DatasetInterface $dataset, array $options): void;

    public function close(EtlReport $report): void;
}
