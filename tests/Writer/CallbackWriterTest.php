<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Tests\Writer;

use Ang3\Component\ETL\Contract\ContextInterface;
use Ang3\Component\ETL\Contract\Enum\RowStatus;
use Ang3\Component\ETL\Metadata\RowMetadata;
use Ang3\Component\ETL\Result\ProcessedRow;
use Ang3\Component\ETL\Writer\CallbackWriter;
use PHPUnit\Framework\TestCase;

final class CallbackWriterTest extends TestCase
{
    public function testDelegatesToTheCallback(): void
    {
        $received = [];
        $writer = new CallbackWriter(static function (ProcessedRow $row, ContextInterface $context) use (&$received): void {
            $received[] = [$row, $context];
        });
        $row = new ProcessedRow(new RowMetadata(), new RowMetadata(), RowStatus::Valid);
        $context = $this->createStub(ContextInterface::class);

        $writer->write($row, $context);

        self::assertSame([[$row, $context]], $received);
    }
}
