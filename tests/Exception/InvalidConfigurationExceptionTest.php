<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Tests\Exception;

use Ang3\Component\ETL\Configuration\ConfigurationViolation;
use Ang3\Component\ETL\Configuration\ConfigurationViolationCode;
use Ang3\Component\ETL\Contract\Enum\ErrorStage;
use Ang3\Component\ETL\Contract\Enum\EtlErrorCode;
use Ang3\Component\ETL\Exception\InvalidConfigurationException;
use Ang3\Component\ETL\Exception\StagedExceptionInterface;
use Ang3\Component\ETL\Exception\TechnicalEtlException;
use PHPUnit\Framework\TestCase;

final class InvalidConfigurationExceptionTest extends TestCase
{
    public function testDefaults(): void
    {
        $violations = [
            new ConfigurationViolation('timezone', ConfigurationViolationCode::MissingOption, 'The option "timezone" is required.'),
            new ConfigurationViolation('', ConfigurationViolationCode::InvalidStructure, 'The configuration must be an array.'),
        ];
        $exception = new InvalidConfigurationException($violations);

        self::assertInstanceOf(TechnicalEtlException::class, $exception);
        self::assertInstanceOf(StagedExceptionInterface::class, $exception);
        self::assertSame(ErrorStage::Configuration, $exception->stage());
        self::assertSame(EtlErrorCode::InvalidConfiguration, $exception->errorCode());
        self::assertSame(['violations' => 2], $exception->errorParameters());
        self::assertSame($violations, $exception->violations());
        self::assertSame(
            "Invalid configuration:\n- timezone: The option \"timezone\" is required.\n- The configuration must be an array.",
            $exception->getMessage(),
        );
    }

    public function testPrefixedCopy(): void
    {
        $exception = new InvalidConfigurationException([
            new ConfigurationViolation('timezone', ConfigurationViolationCode::MissingOption, 'Required.'),
        ]);

        $prefixed = $exception->withPathPrefix('fields[0].steps[2].options');

        self::assertSame('fields[0].steps[2].options.timezone', $prefixed->violations()[0]->path);
        self::assertSame('timezone', $exception->violations()[0]->path);
    }

    public function testAtLeastOneViolationIsRequired(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new InvalidConfigurationException([]);
    }
}
