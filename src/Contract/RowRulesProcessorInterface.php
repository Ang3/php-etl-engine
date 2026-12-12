<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Contract;

use Ang3\Component\ETL\Metadata\ComponentMetadata;
use Ang3\Component\ETL\Metadata\RowFilterMetadata;
use Ang3\Component\ETL\Result\SkipReason;

/**
 * Runs the row filters and the row validators declared by a definition.
 */
interface RowRulesProcessorInterface
{
    public function filter(RowFilterMetadata $filter, ContextInterface $context): ?SkipReason;

    public function validate(ComponentMetadata $validator, ContextInterface $context): void;
}
