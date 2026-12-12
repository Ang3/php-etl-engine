<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Contract;

use Ang3\Component\ETL\Result\EtlReport;

interface PipelineInterface
{
    /**
     * Processes every row of the dataset, one at a time.
     *
     * @param array<string, mixed> $options options of the run, exposed to every component through the context
     */
    public function process(DatasetInterface $dataset, array $options = []): EtlReport;
}
