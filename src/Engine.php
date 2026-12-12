<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL;

use Ang3\Component\ETL\Contract\DatasetInterface;
use Ang3\Component\ETL\Contract\PipelineInterface;
use Ang3\Component\ETL\Result\EtlReport;

/**
 * Entry point of the library: runs a pipeline over a dataset.
 */
readonly class Engine
{
    public function __construct(private PipelineInterface $pipeline)
    {
    }

    /**
     * @param array<string, mixed> $options options of the run, exposed to every component through the context
     */
    public function process(DatasetInterface $dataset, array $options = []): EtlReport
    {
        return $this->pipeline->process($dataset, $options);
    }
}
