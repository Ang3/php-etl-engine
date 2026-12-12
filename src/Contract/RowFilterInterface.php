<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Contract;

use Ang3\Component\ETL\Result\SkipReason;

/**
 * Excludes rows from the processing, one row at a time (e.g. blank lines, total lines).
 *
 * A skipped row is neither valid nor invalid: it is counted apart and still handed to the writer.
 */
interface RowFilterInterface extends ConfigurableComponentInterface
{
    /**
     * @param array<string, mixed> $options options already resolved against self::optionsSchema()
     *
     * @return SkipReason|null why the row is skipped, or null to keep it
     */
    public function filter(array $options, ContextInterface $context): ?SkipReason;
}
