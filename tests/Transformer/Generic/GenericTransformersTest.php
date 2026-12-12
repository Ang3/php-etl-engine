<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Tests\Transformer\Generic;

use Ang3\Component\ETL\Configuration\DefaultConfigurationValidator;
use Ang3\Component\ETL\Factory\DefaultContextFactory;
use Ang3\Component\ETL\Factory\DefaultErrorFactory;
use Ang3\Component\ETL\Factory\DefaultOutputRowFactory;
use Ang3\Component\ETL\Metadata\ComponentMetadata;
use Ang3\Component\ETL\Metadata\FieldMetadata;
use Ang3\Component\ETL\Metadata\FieldSourceMetadata;
use Ang3\Component\ETL\Metadata\FieldTargetMetadata;
use Ang3\Component\ETL\Metadata\IndexedRowMetadata;
use Ang3\Component\ETL\Pipeline\DefaultPipeline;
use Ang3\Component\ETL\Processor\DefaultFieldProcessor;
use Ang3\Component\ETL\Registry\FieldTransformerRegistry;
use Ang3\Component\ETL\Resolver\DefaultFieldValueResolver;
use Ang3\Component\ETL\Resolver\DefaultHeaderResolver;
use Ang3\Component\ETL\Tests\Fixtures\ArrayDataset;
use Ang3\Component\ETL\Tests\Fixtures\CallableNamedFieldTransformer;
use Ang3\Component\ETL\Tests\Fixtures\RecordingWriter;
use Ang3\Component\ETL\Transformer\Generic\GenericTransformers;
use Ang3\Component\ETL\Transformer\StepsFieldTransformer;
use PHPUnit\Framework\TestCase;

final class GenericTransformersTest extends TestCase
{
    public function testEveryGenericTransformerHasAUniqueName(): void
    {
        $names = array_map(static fn ($transformer): string => $transformer->name(), GenericTransformers::all());

        self::assertSame(['clean', 'case', 'default', 'constant', 'map', 'regex_extract', 'regex_replace', 'number', 'boolean', 'date', 'template'], $names);
    }

    public function testRegistryAcceptsAdditionalTransformers(): void
    {
        $registry = GenericTransformers::registry([new CallableNamedFieldTransformer('custom', static fn (mixed $value): mixed => $value)]);

        self::assertTrue($registry->has('date'));
        self::assertTrue($registry->has('custom'));
    }

    public function testConfigurationDrivenPipeline(): void
    {
        $transformers = GenericTransformers::registry();
        $registry = new FieldTransformerRegistry();
        $registry->add(new StepsFieldTransformer($transformers));
        $writer = new RecordingWriter();

        $pipeline = new DefaultPipeline(
            contextFactory: new DefaultContextFactory(),
            fieldProcessor: new DefaultFieldProcessor(new DefaultFieldValueResolver(new DefaultHeaderResolver()), $registry),
            outputRowFactory: new DefaultOutputRowFactory(),
            writer: $writer,
            errorFactory: new DefaultErrorFactory(),
            configurationValidator: new DefaultConfigurationValidator($transformers),
        );

        $dataset = new ArrayDataset(
            [
                new FieldMetadata('reference', 'string', new FieldTargetMetadata('record', 'reference'), new FieldSourceMetadata('REF DO', ['REF_DO']), steps: [
                    new ComponentMetadata('clean'),
                ]),
                new FieldMetadata('role', 'string', source: new FieldSourceMetadata('Type'), steps: [
                    new ComponentMetadata('map', ['map' => ['1-Global' => 'record'], 'unknown' => 'default', 'default' => 'piece']),
                ]),
                new FieldMetadata('amount', 'int', new FieldTargetMetadata('piece', 'amount'), new FieldSourceMetadata('MONTANT'), steps: [
                    new ComponentMetadata('number', ['decimal_separator' => ',', 'minor_units' => 2]),
                ]),
                new FieldMetadata('date', 'date', new FieldTargetMetadata('piece', 'date'), new FieldSourceMetadata('DATE'), steps: [
                    new ComponentMetadata('date', ['formats' => ['d/m/Y', 'd/m/Y H:i'], 'time' => 'noon']),
                ]),
                new FieldMetadata('subject', 'string', new FieldTargetMetadata('record', 'subject'), steps: [
                    new ComponentMetadata('template', ['template' => 'Facture(s) n° {reference}']),
                ]),
            ],
            [
                new IndexedRowMetadata(['REF_DO' => ' A-1 ', 'Type' => '2-Detail', 'MONTANT' => '1 234,50 €', 'DATE' => '15/01/2024'], 0),
                new IndexedRowMetadata(['REF_DO' => 'A-2', 'Type' => '1-Global', 'MONTANT' => 'abc', 'DATE' => '31/02/2024'], 1),
            ],
        );

        $report = $pipeline->process($dataset);

        self::assertFalse($report->hasFatalError());
        self::assertSame(1, $report->validRows());
        self::assertSame(1, $report->invalidRows());
        self::assertSame(2, $report->errorCount());

        $output = $writer->written[0]->output;
        self::assertSame('A-1', $output->get('reference'));
        self::assertSame('piece', $output->get('role'));
        self::assertSame(123450, $output->get('amount'));
        self::assertInstanceOf(\DateTimeImmutable::class, $output->get('date'));
        self::assertSame('2024-01-15 12:00:00', $output->get('date')->format('Y-m-d H:i:s'));
        self::assertSame('Facture(s) n° A-1', $output->get('subject'));
        self::assertSame('record', $writer->written[1]->output->get('role'));
    }
}
