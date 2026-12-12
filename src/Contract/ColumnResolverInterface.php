<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Contract;

use Ang3\Component\ETL\Metadata\FieldSourceMetadata;

/**
 * Finds the input column of a field source in the current row.
 *
 * A column is a key of the input rows, whatever the source: a CSV header, a JSON property, a SQL column...
 */
interface ColumnResolverInterface
{
    /**
     * @return string|null the input key to read, null when none of the candidates is found
     */
    public function resolve(FieldSourceMetadata $source, ContextInterface $context): ?string;
}
