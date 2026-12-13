<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Tests\Pipeline;

use Ang3\Component\ETL\Engine;
use Ang3\Component\ETL\Metadata\ComponentMetadata;
use Ang3\Component\ETL\Metadata\FieldMetadata;
use Ang3\Component\ETL\Metadata\FieldSourceMetadata;
use Ang3\Component\ETL\Metadata\IndexedRowMetadata;
use Ang3\Component\ETL\Pipeline\PipelineBuilder;
use Ang3\Component\ETL\Registry\ComponentRegistry;
use Ang3\Component\ETL\Tests\Fixtures\ArrayDataset;
use Ang3\Component\ETL\Tests\Fixtures\CallableFieldTransformer;
use Ang3\Component\ETL\Tests\Fixtures\DecimalTransformer;
use Ang3\Component\ETL\Tests\Fixtures\RecordingWriter;
use Ang3\Component\ETL\Transformer\ChainTransformer;
use PHPUnit\Framework\TestCase;

final class PipelineBuilderTest extends TestCase
{
    public function testGenericTransformersAreRegisteredByDefault(): void
    {
        $builder = PipelineBuilder::create();

        self::assertTrue($builder->getTransformers()->has('template'));
        self::assertTrue($builder->getTransformers()->has('coalesce'));
    }

    public function testAWriterIsRequired(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('A writer is required to build a pipeline.');

        PipelineBuilder::create()->build();
    }

    public function testBuildsAnEngineUsingTheSharedRegistry(): void
    {
        $writer = new RecordingWriter();
        $builder = PipelineBuilder::create()->writer($writer)->addTransformer(new CallableFieldTransformer('trim', static fn (mixed $value): mixed => \is_string($value) ? trim($value) : $value))->addTransformer(new DecimalTransformer());
        $builder->addTransformer(ChainTransformer::fromRegistry('eur_amount', [
            new ComponentMetadata('trim'),
            new ComponentMetadata('decimal', ['decimal_separator' => ',', 'minor_units' => 2]),
        ], $builder->getTransformers()));

        $engine = $builder->buildEngine();
        $report = $engine->process(new ArrayDataset(
            [new FieldMetadata('amount', source: new FieldSourceMetadata('Montant'), steps: [new ComponentMetadata('eur_amount')])],
            [new IndexedRowMetadata(['Montant' => '19,99 €'], 0)],
        ));

        self::assertInstanceOf(Engine::class, $engine);
        self::assertFalse($report->hasFatalError());
        self::assertSame(1999, $writer->written[0]->output->get('amount'));
    }

    public function testTheRegistryCanBeReplaced(): void
    {
        $writer = new RecordingWriter();
        $registry = new ComponentRegistry([new CallableFieldTransformer('upper', static fn (mixed $value): string => strtoupper((string) $value))], 'transformer');

        $report = PipelineBuilder::create()->transformers($registry)->writer($writer)->build()->process(new ArrayDataset(
            [new FieldMetadata('a', steps: [new ComponentMetadata('upper')]), new FieldMetadata('b', steps: [new ComponentMetadata('template', ['template' => '{a}'])])],
            [new IndexedRowMetadata(['a' => 'x'], 0)],
        ));

        // The generic transformers are not registered anymore
        self::assertTrue($report->hasFatalError());
        self::assertSame('fields[1].steps[0].name', $report->configurationViolations()[0]->path);
    }
}
