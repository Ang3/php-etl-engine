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
 * Wraps an unexpected (non-ETL) exception raised while resolving or transforming the value of a field.
 */
final class FieldProcessingException extends TechnicalEtlException implements StagedExceptionInterface
{
    use ValueStringifierTrait;

    /**
     * @param int|null    $step        index of the failing step, when the failure happened in a step
     * @param string|null $transformer name of the transformer of the failing step
     */
    public function __construct(
        private readonly FieldMetadata $field,
        private readonly ErrorStage $stage,
        private readonly mixed $rawValue,
        \Throwable $previous,
        private readonly ?int $step = null,
        private readonly ?string $transformer = null,
        ?string $message = null,
    ) {
        parent::__construct(
            message: $message ?? sprintf(
                'Unexpected error while processing field "%s" at stage "%s"%s.',
                $field->reference,
                $stage->value,
                null === $transformer ? '' : sprintf(' (step #%d "%s")', $step, $transformer),
            ),
            errorCode: EtlErrorCode::FieldProcessingFailed,
            errorParameters: [
                'field' => $field->reference,
                'stage' => $stage->value,
                'step' => $step,
                'transformer' => $transformer,
                'raw_value' => self::stringifyValue($rawValue),
                'previous_exception' => $previous::class,
                'previous_message' => $previous->getMessage(),
            ],
            previous: $previous,
        );
    }

    public function field(): FieldMetadata
    {
        return $this->field;
    }

    public function stage(): ErrorStage
    {
        return $this->stage;
    }

    public function rawValue(): mixed
    {
        return $this->rawValue;
    }

    public function step(): ?int
    {
        return $this->step;
    }

    public function transformer(): ?string
    {
        return $this->transformer;
    }
}
