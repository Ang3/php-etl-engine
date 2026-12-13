<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Tests\Transformer\Generic;

use Ang3\Component\ETL\Context\DefaultContext;
use Ang3\Component\ETL\Contract\DatasetInterface;
use Ang3\Component\ETL\Metadata\FieldMetadata;
use Ang3\Component\ETL\Metadata\RowMetadata;
use Ang3\Component\ETL\Transformer\Generic\CoalesceTransformer;
use PHPUnit\Framework\TestCase;

final class CoalesceTransformerTest extends TestCase
{
    public function testCoalesceReadsTheOtherValuesOfTheRow(): void
    {
        $context = new DefaultContext($this->createStub(DatasetInterface::class), new RowMetadata(['Phone 1' => ' ', 'Phone 2' => '0102030405']), new RowMetadata(['mobile' => null]));
        $transformer = new CoalesceTransformer();
        $options = $transformer->optionsSchema()->resolve(['fields' => ['mobile', 'Phone 1', 'Phone 2']]);

        self::assertSame('0102030405', $transformer->transform('', $options, new FieldMetadata('phone'), $context));
        self::assertSame('0600000000', $transformer->transform('0600000000', $options, new FieldMetadata('phone'), $context));
        self::assertNull($transformer->transform(null, $transformer->optionsSchema()->resolve(['fields' => ['mobile']]), new FieldMetadata('phone'), $context));
    }
}
