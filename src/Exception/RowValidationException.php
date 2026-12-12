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
 * Thrown by a row validator when a row breaks a rule involving several values.
 */
final class RowValidationException extends ValidationEtlException implements StagedExceptionInterface
{
    /**
     * @param list<string>               $fields            references of the values involved
     * @param array<string, scalar|null> $details           structured details added to the error parameters
     * @param array<string, scalar|null> $appCodeParameters
     */
    public function __construct(
        string $message,
        private readonly array $fields = [],
        private readonly ?string $validator = null,
        array $details = [],
        ?string $appCode = null,
        array $appCodeParameters = [],
        ?\Throwable $previous = null,
    ) {
        parent::__construct(
            message: $message,
            errorCode: EtlErrorCode::RowValidationFailed,
            errorParameters: [
                'validator' => $validator,
                'fields' => implode(', ', $fields),
            ] + $details,
            appCode: $appCode,
            appCodeParameters: $appCodeParameters,
            previous: $previous,
        );
    }

    /**
     * @return list<string>
     */
    public function fields(): array
    {
        return $this->fields;
    }

    public function validator(): ?string
    {
        return $this->validator;
    }

    public function stage(): ErrorStage
    {
        return ErrorStage::RowValidation;
    }
}
