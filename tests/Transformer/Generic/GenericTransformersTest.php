<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Tests\Transformer\Generic;

use Ang3\Component\ETL\Metadata\ComponentMetadata;
use Ang3\Component\ETL\Metadata\FieldMetadata;
use Ang3\Component\ETL\Metadata\FieldSourceMetadata;
use Ang3\Component\ETL\Metadata\FieldTargetMetadata;
use Ang3\Component\ETL\Metadata\IndexedRowMetadata;
use Ang3\Component\ETL\Pipeline\PipelineBuilder;
use Ang3\Component\ETL\Tests\Fixtures\ArrayDataset;
use Ang3\Component\ETL\Tests\Fixtures\CallableFieldTransformer;
use Ang3\Component\ETL\Tests\Fixtures\RecordingWriter;
use Ang3\Component\ETL\Transformer\Generic\GenericTransformers;
use PHPUnit\Framework\TestCase;

final class GenericTransformersTest extends TestCase
{
    public function testEveryGenericTransformerHasAUniqueName(): void
    {
        $names = array_map(static fn ($transformer): string => $transformer->name(), GenericTransformers::all());

        self::assertSame(['clean', 'case', 'default', 'constant', 'map', 'regex_extract', 'regex_replace', 'number', 'boolean', 'date', 'template', 'email', 'iban', 'bic', 'url', 'uuid', 'country', 'currency', 'split', 'coalesce', 'truncate', 'pad', 'replace', 'ascii', 'keep_characters', 'json', 'hash'], $names);
    }

    public function testRegistryAcceptsAdditionalTransformers(): void
    {
        $registry = GenericTransformers::registry([new CallableFieldTransformer('custom', static fn (mixed $value): mixed => $value)]);

        self::assertTrue($registry->has('date'));
        self::assertTrue($registry->has('custom'));
    }

    public function testConfigurationDrivenPipeline(): void
    {
        $writer = new RecordingWriter();
        $pipeline = PipelineBuilder::create()->writer($writer)->build();

        $dataset = new ArrayDataset(
            [
                new FieldMetadata('reference', source: new FieldSourceMetadata('Order ID', ['order_id']), target: new FieldTargetMetadata('order', 'reference'), steps: [
                    new ComponentMetadata('clean'),
                ]),
                new FieldMetadata('role', source: new FieldSourceMetadata('Type'), steps: [
                    new ComponentMetadata('map', ['map' => ['H' => 'header'], 'unknown' => 'default', 'default' => 'line']),
                ]),
                new FieldMetadata('amount', source: new FieldSourceMetadata('Total'), target: new FieldTargetMetadata('order_line', 'amount'), steps: [
                    new ComponentMetadata('number', ['decimal_separator' => ',', 'minor_units' => 2]),
                ]),
                new FieldMetadata('date', source: new FieldSourceMetadata('Order date'), target: new FieldTargetMetadata('order_line', 'date'), steps: [
                    new ComponentMetadata('date', ['formats' => ['d/m/Y', 'd/m/Y H:i'], 'time' => 'noon']),
                ]),
                new FieldMetadata('label', target: new FieldTargetMetadata('order', 'label'), steps: [
                    new ComponentMetadata('template', ['template' => 'Order n° {reference}']),
                ]),
            ],
            [
                new IndexedRowMetadata(['order_id' => ' A-1 ', 'Type' => 'D', 'Total' => '1 234,50 €', 'Order date' => '15/01/2024'], 0),
                new IndexedRowMetadata(['order_id' => 'A-2', 'Type' => 'H', 'Total' => 'abc', 'Order date' => '31/02/2024'], 1),
            ],
        );

        $report = $pipeline->process($dataset);

        self::assertFalse($report->hasFatalError());
        self::assertSame(1, $report->validRows());
        self::assertSame(1, $report->invalidRows());
        self::assertSame(2, $report->errorCount());

        $output = $writer->written[0]->output;
        self::assertSame('A-1', $output->get('reference'));
        self::assertSame('line', $output->get('role'));
        self::assertSame(123450, $output->get('amount'));
        self::assertInstanceOf(\DateTimeImmutable::class, $output->get('date'));
        self::assertSame('2024-01-15 12:00:00', $output->get('date')->format('Y-m-d H:i:s'));
        self::assertSame('Order n° A-1', $output->get('label'));
        self::assertSame('header', $writer->written[1]->output->get('role'));
    }
}
