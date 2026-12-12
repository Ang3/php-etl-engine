<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Tests\Dataset;

use Ang3\Component\ETL\Contract\PositionedRowInterface;
use Ang3\Component\ETL\Dataset\Dataset;
use Ang3\Component\ETL\Metadata\FieldMetadata;
use Ang3\Component\ETL\Metadata\IndexedRowMetadata;
use PHPUnit\Framework\TestCase;

final class DatasetTest extends TestCase
{
    public function testExposesItsFieldsAndRows(): void
    {
        $fields = [new FieldMetadata('a')];
        $rows = [new IndexedRowMetadata(['a' => 1], 0)];
        $dataset = new Dataset($fields, $rows);

        self::assertSame($fields, $dataset->getDefinition()->fields);
        self::assertSame($rows, $dataset->getRows());
    }

    public function testWrapsArraysIntoPositionedRowsLazily(): void
    {
        $read = 0;
        $source = (static function () use (&$read): \Generator {
            foreach ([['a' => 1], ['a' => 2]] as $row) {
                ++$read;

                yield $row;
            }
        })();

        $dataset = Dataset::fromArrays([new FieldMetadata('a')], $source, firstSourceLineNumber: 2);
        self::assertSame(0, $read);

        $rows = [];

        foreach ($dataset->getRows() as $row) {
            self::assertInstanceOf(PositionedRowInterface::class, $row);
            $rows[] = [$row->all(), $row->rowIndex(), $row->sourceLineNumber()];
        }

        self::assertSame([[['a' => 1], 0, 2], [['a' => 2], 1, 3]], $rows);
    }

    public function testSourceLineNumbersAreOptional(): void
    {
        foreach (Dataset::fromArrays([], [['a' => 1]])->getRows() as $row) {
            self::assertInstanceOf(PositionedRowInterface::class, $row);
            self::assertNull($row->sourceLineNumber());
        }
    }
}
