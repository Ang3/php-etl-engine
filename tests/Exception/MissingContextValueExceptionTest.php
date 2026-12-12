<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Tests\Exception;

use Ang3\Component\ETL\Contract\Enum\EtlErrorCode;
use Ang3\Component\ETL\Exception\MissingContextValueException;
use Ang3\Component\ETL\Exception\TechnicalEtlException;
use PHPUnit\Framework\TestCase;

final class MissingContextValueExceptionTest extends TestCase
{
    public function testDefaults(): void
    {
        $exception = new MissingContextValueException('amount');

        self::assertInstanceOf(TechnicalEtlException::class, $exception);
        self::assertInstanceOf(\RuntimeException::class, $exception);
        self::assertSame('Missing required key "amount".', $exception->getMessage());
        self::assertSame(EtlErrorCode::MissingContextValue, $exception->errorCode());
        self::assertSame('amount', $exception->key());
        self::assertSame(['key' => 'amount'], $exception->errorParameters());
    }
}
