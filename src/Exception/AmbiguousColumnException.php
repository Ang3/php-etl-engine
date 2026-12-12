<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Exception;

use Ang3\Component\ETL\Contract\Enum\ErrorStage;
use Ang3\Component\ETL\Contract\Enum\EtlErrorCode;

/**
 * Thrown when a field source matches several columns once their names are normalized (e.g. "Name" and "NAME").
 */
final class AmbiguousColumnException extends ValidationEtlException implements StagedExceptionInterface
{
    /**
     * @param list<string> $columns the matching columns
     */
    public function __construct(
        private readonly string $candidate,
        private readonly array $columns,
        ?string $message = null,
        ?\Throwable $previous = null,
    ) {
        parent::__construct(
            message: $message ?? sprintf('The column "%s" is ambiguous: it matches the columns "%s".', $candidate, implode('", "', $columns)),
            errorCode: EtlErrorCode::AmbiguousColumn,
            errorParameters: [
                'candidate' => $candidate,
                'columns' => implode(', ', $columns),
            ],
            previous: $previous,
        );
    }

    public function candidate(): string
    {
        return $this->candidate;
    }

    /**
     * @return list<string>
     */
    public function columns(): array
    {
        return $this->columns;
    }

    public function stage(): ErrorStage
    {
        return ErrorStage::FieldResolution;
    }
}
