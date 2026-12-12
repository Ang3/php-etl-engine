<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Tests\Definition;

use Ang3\Component\ETL\Definition\Definition;
use Ang3\Component\ETL\Metadata\FieldMetadata;
use Ang3\Component\ETL\Tests\Fixtures\ArrayDataset;
use PHPUnit\Framework\TestCase;

final class DefinitionTest extends TestCase
{
    public function testBuiltFromTheFieldsOfADataset(): void
    {
        $fields = [new FieldMetadata('a', 'string'), new FieldMetadata('b', 'string')];

        self::assertSame($fields, Definition::fromDataset(new ArrayDataset($fields, []))->fields);
    }
}
