<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Exception;

use Ang3\Component\ETL\Contract\Enum\EtlErrorCode;

/**
 * Thrown when a component requires a context value that was neither cached, transformed nor provided as input.
 */
final class MissingContextValueException extends TechnicalEtlException
{
    public function __construct(
        private readonly string $key,
        ?string $message = null,
        ?\Throwable $previous = null,
    ) {
        parent::__construct(
            message: $message ?? sprintf('Missing required key "%s".', $key),
            errorCode: EtlErrorCode::MissingContextValue,
            errorParameters: [
                'key' => $key,
            ],
            previous: $previous,
        );
    }

    public function key(): string
    {
        return $this->key;
    }
}
