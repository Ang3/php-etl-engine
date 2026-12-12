<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Contract;

use Ang3\Component\ETL\Definition\Definition;
use Ang3\Component\ETL\Structure\StructureReport;

/**
 * Checks the columns of the data against the fields of a definition, without reading any row.
 *
 * Usable on its own, e.g. to give an immediate feedback on data before processing it.
 */
interface StructureValidatorInterface
{
    /**
     * @param list<string> $columns the columns of the data (e.g. the header of a file, the properties of a JSON object)
     */
    public function validate(Definition $definition, array $columns): StructureReport;
}
