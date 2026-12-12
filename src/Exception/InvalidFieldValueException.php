<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Exception;

use Ang3\Component\ETL\Contract\Enum\EtlErrorCode;
use Ang3\Component\ETL\Metadata\FieldMetadata;

final class InvalidFieldValueException extends ValidationEtlException
{
    use ValueStringifierTrait;

    /**
     * @param array<string, scalar|null> $appCodeParameters
     * @param EtlErrorCode               $errorCode         a more specific code than InvalidFieldValue (e.g. InvalidDate)
     * @param array<string, scalar|null> $details           structured details added to the error parameters (e.g. the expected format)
     */
    public function __construct(
        private readonly FieldMetadata $field,
        private readonly mixed $value,
        ?string $appCode = null,
        array $appCodeParameters = [],
        ?string $message = null,
        ?\Throwable $previous = null,
        EtlErrorCode $errorCode = EtlErrorCode::InvalidFieldValue,
        array $details = [],
    ) {
        parent::__construct(
            message: $message ?? sprintf(
                'Invalid value for field "%s".',
                $field->reference,
            ),
            errorCode: $errorCode,
            errorParameters: [
                'field' => $field->reference,
                'type' => $field->type,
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
}
