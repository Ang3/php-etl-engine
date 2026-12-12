<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Contract;

interface ContextFactoryInterface
{
    /**
     * @param array<string, mixed> $options options of the run
     */
    public function create(
        DatasetInterface $dataset,
        RowInterface $input,
        MutableRowInterface $output,
        array $options = [],
    ): ContextInterface;
}
