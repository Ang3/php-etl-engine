<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Writer;

use Ang3\Component\ETL\Contract\ContextInterface;
use Ang3\Component\ETL\Contract\WriterInterface;
use Ang3\Component\ETL\Result\ProcessedRow;

/**
 * Writer delegating to a callable: handy for prototypes, small jobs and tests.
 */
final readonly class CallbackWriter implements WriterInterface
{
    /**
     * @param \Closure(ProcessedRow, ContextInterface): void $callback
     */
    public function __construct(private \Closure $callback)
    {
    }

    public function write(ProcessedRow $row, ContextInterface $context): void
    {
        ($this->callback)($row, $context);
    }
}
