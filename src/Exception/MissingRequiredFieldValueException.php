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
use Ang3\Component\ETL\Metadata\FieldMetadata;

/**
 * Thrown when a required field finds none of its source columns in the input row.
 */
final class MissingRequiredFieldValueException extends ValidationEtlException implements StagedExceptionInterface
{
    /**
     * @param array<string, scalar|null> $appCodeParameters
     */
    public function __construct(
        private readonly FieldMetadata $field,
        private readonly ?string $sourceKey = null,
        ?string $message = null,
        ?string $appCode = null,
        array $appCodeParameters = [],
        ?\Throwable $previous = null,
    ) {
        parent::__construct(
            message: $message ?? sprintf('Missing required value for field "%s".', $field->reference),
            errorCode: EtlErrorCode::MissingRequiredField,
            errorParameters: [
                'field' => $field->reference,
                'source' => $sourceKey,
            ],
            appCode: $appCode,
            appCodeParameters: $appCodeParameters,
            previous: $previous,
        );
    }

    public function field(): FieldMetadata
    {
        return $this->field;
    }

    public function sourceKey(): ?string
    {
        return $this->sourceKey;
    }

    public function stage(): ErrorStage
    {
        return ErrorStage::FieldResolution;
    }
}
