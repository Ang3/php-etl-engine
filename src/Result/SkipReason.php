<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Result;

/**
 * Why a row filter excluded a row.
 */
final readonly class SkipReason
{
    /**
     * @param string                     $code       stable code, e.g. "blank_row"
     * @param array<string, scalar|null> $parameters structured details
     * @param string|null                $filter     name of the filter, set by the pipeline
     */
    public function __construct(
        public string $code,
        public string $message,
        public array $parameters = [],
        public ?string $filter = null,
    ) {
    }

    public function withFilter(string $filter): self
    {
        return new self($this->code, $this->message, $this->parameters, $filter);
    }
}
