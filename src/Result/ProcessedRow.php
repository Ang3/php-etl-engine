<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Result;

use Ang3\Component\ETL\Contract\Enum\RowStatus;
use Ang3\Component\ETL\Contract\RowInterface;
use Ang3\Component\ETL\Error\EtlError;

final readonly class ProcessedRow
{
    /**
     * @param list<EtlError>  $errors     errors of the row (fields, row validators, row filters)
     * @param SkipReason|null $skipReason why the row was skipped, when its status is RowStatus::Skipped
     * @param list<EtlError>  $warnings   errors which did not invalidate the row, through the policy of their field (InvalidFieldPolicy)
     */
    public function __construct(
        public RowInterface $input,
        public RowInterface $output,
        public RowStatus $status,
        public ?int $rowIndex = null,
        public ?int $sourceLineNumber = null,
        public array $errors = [],
        public ?SkipReason $skipReason = null,
        public array $warnings = [],
    ) {
    }

    public function isValid(): bool
    {
        return RowStatus::Valid === $this->status;
    }

    public function isInvalid(): bool
    {
        return RowStatus::Invalid === $this->status;
    }

    public function hasWarnings(): bool
    {
        return [] !== $this->warnings;
    }

    public function isSkipped(): bool
    {
        return RowStatus::Skipped === $this->status;
    }
}
