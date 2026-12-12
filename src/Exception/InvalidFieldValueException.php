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
 * Thrown when the value of a field is invalid (e.g. a malformed date or number).
 */
final class InvalidFieldValueException extends ValidationEtlException implements StagedExceptionInterface
{
    use ValueStringifierTrait;

    /**
     * @param EtlErrorCode               $errorCode         InvalidFieldValue, or a more specific code (e.g. InvalidDate)
     * @param array<string, scalar|null> $details           structured details added to the error parameters (e.g. the expected format)
     * @param array<string, scalar|null> $appCodeParameters
     */
    public function __construct(
        private readonly FieldMetadata $field,
        private readonly mixed $value,
        EtlErrorCode $errorCode = EtlErrorCode::InvalidFieldValue,
        array $details = [],
        ?string $message = null,
        ?string $appCode = null,
        array $appCodeParameters = [],
        ?\Throwable $previous = null,
    ) {
        parent::__construct(
            message: $message ?? sprintf('Invalid value for field "%s".', $field->reference),
            errorCode: $errorCode,
            errorParameters: [
                'field' => $field->reference,
                'value' => self::stringifyValue($value),
            ] + $details,
            appCode: $appCode,
            appCodeParameters: $appCodeParameters,
            previous: $previous,
        );
    }

    public function field(): FieldMetadata
    {
        return $this->field;
    }

    public function value(): mixed
    {
        return $this->value;
    }

    public function stage(): ErrorStage
    {
        return ErrorStage::FieldTransformation;
    }
}
