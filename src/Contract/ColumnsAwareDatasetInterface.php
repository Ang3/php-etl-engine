<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Contract;

/**
 * A dataset knowing its columns before reading its rows (e.g. from the header of a file), so that its structure can be
 * validated before the first row.
 */
interface ColumnsAwareDatasetInterface extends DatasetInterface
{
    /**
     * @return list<string>|null the columns, as given by the source (duplicates and empty names included), null if unknown
     */
    public function getColumns(): ?array;
}
