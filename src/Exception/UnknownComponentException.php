<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Exception;

use Ang3\Component\ETL\Contract\Enum\EtlErrorCode;

final class UnknownComponentException extends TechnicalEtlException
{
    public function __construct(
        private readonly string $name,
        private readonly string $componentType = 'component',
        ?string $message = null,
        ?\Throwable $previous = null,
    ) {
        parent::__construct(
            message: $message ?? sprintf('Unknown %s "%s".', $componentType, $name),
            errorCode: EtlErrorCode::UnknownComponent,
            errorParameters: [
                'name' => $name,
                'component_type' => $componentType,
            ],
            previous: $previous,
        );
    }

    public function name(): string
    {
        return $this->name;
    }

    public function componentType(): string
    {
        return $this->componentType;
    }
}
