<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Contract;

use Ang3\Component\ETL\Definition\Definition;

/**
 * Data to process: the definition (fields, row filters, row validators) and the rows.
 */
interface DatasetInterface
{
    public function getDefinition(): Definition;

    /**
     * The rows, read one at a time: return a generator to stream them from their source.
     *
     * @return iterable<RowInterface>
     */
    public function getRows(): iterable;
}
