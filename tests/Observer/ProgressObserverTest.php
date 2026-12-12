<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Tests\Observer;

use Ang3\Component\ETL\Dataset\Dataset;
use Ang3\Component\ETL\Metadata\FieldMetadata;
use Ang3\Component\ETL\Observer\ProgressObserver;
use Ang3\Component\ETL\Pipeline\PipelineBuilder;
use Ang3\Component\ETL\Result\EtlReport;
use Ang3\Component\ETL\Writer\CallbackWriter;
use PHPUnit\Framework\TestCase;

final class ProgressObserverTest extends TestCase
{
    public function testCalledEveryIntervalThenAtTheEnd(): void
    {
        $calls = [];
        $observer = new ProgressObserver(static function (EtlReport $report, bool $finished) use (&$calls): void {
            $calls[] = [$report->processedRows(), $finished];
        }, interval: 2);

        PipelineBuilder::create()
            ->writer(new CallbackWriter(static function (): void {}))
            ->addObserver($observer)
            ->build()
            ->process(Dataset::fromArrays([new FieldMetadata('a')], array_fill(0, 5, ['a' => 1])))
        ;

        self::assertSame([[2, false], [4, false], [5, true]], $calls);
    }

    public function testIntervalMustBePositive(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new ProgressObserver(static function (): void {}, interval: 0);
    }
}
