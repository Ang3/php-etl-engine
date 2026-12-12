<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Tests\Exception;

use Ang3\Component\ETL\Contract\Enum\ErrorStage;
use Ang3\Component\ETL\Exception\InvalidFieldValueException;
use Ang3\Component\ETL\Exception\MissingRequiredFieldValueException;
use Ang3\Component\ETL\Exception\RowValidationException;
use Ang3\Component\ETL\Exception\StagedExceptionInterface;
use Ang3\Component\ETL\Exception\UnsupportedFieldValueException;
use Ang3\Component\ETL\Metadata\FieldMetadata;
use PHPUnit\Framework\TestCase;

final class ValidationExceptionStagesTest extends TestCase
{
    public function testDataExceptionsReportTheirStage(): void
    {
        $field = new FieldMetadata('amount');

        $expectations = [
            [new MissingRequiredFieldValueException($field), ErrorStage::FieldResolution],
            [new InvalidFieldValueException($field, 'x'), ErrorStage::FieldTransformation],
            [new UnsupportedFieldValueException($field, [], 'a scalar value'), ErrorStage::FieldTransformation],
            [new RowValidationException('Broken rule.'), ErrorStage::RowValidation],
        ];

        foreach ($expectations as [$exception, $stage]) {
            self::assertInstanceOf(StagedExceptionInterface::class, $exception);
            self::assertSame($stage, $exception->stage());
        }
    }
}
