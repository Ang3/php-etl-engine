<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Tests\Transformer;

use Ang3\Component\ETL\Context\DefaultContext;
use Ang3\Component\ETL\Contract\DatasetInterface;
use Ang3\Component\ETL\Exception\InvalidConfigurationException;
use Ang3\Component\ETL\Metadata\ComponentMetadata;
use Ang3\Component\ETL\Metadata\FieldMetadata;
use Ang3\Component\ETL\Metadata\RowMetadata;
use Ang3\Component\ETL\Tests\Fixtures\CallableFieldTransformer;
use Ang3\Component\ETL\Tests\Fixtures\DecimalTransformer;
use Ang3\Component\ETL\Transformer\ChainTransformer;
use Ang3\Component\ETL\Transformer\Generic\GenericTransformers;
use PHPUnit\Framework\TestCase;

final class ChainTransformerTest extends TestCase
{
    public function testStepsRunInOrder(): void
    {
        $chain = new ChainTransformer('eur_amount', [
            [new CallableFieldTransformer('trim', static fn (mixed $value): mixed => \is_string($value) ? trim($value) : $value), []],
            [new DecimalTransformer(), ['decimal_separator' => ',', 'minor_units' => 2]],
        ]);

        self::assertSame('eur_amount', $chain->name());
        self::assertSame([], $chain->optionsSchema()->definitions());
        self::assertSame(123450, $chain->transform(' 1 234,50 € ', [], new FieldMetadata('amount'), $this->makeContext()));
    }

    public function testCreatedFromDeclarativeSteps(): void
    {
        $chain = ChainTransformer::fromRegistry('eur_amount', [
            new ComponentMetadata('trim'),
            new ComponentMetadata('decimal', ['decimal_separator' => ',', 'minor_units' => 2]),
        ], GenericTransformers::registry([new CallableFieldTransformer('trim', static fn (mixed $value): mixed => \is_string($value) ? trim($value) : $value), new DecimalTransformer()]));

        self::assertSame(1999, $chain->transform('19,99', [], new FieldMetadata('amount'), $this->makeContext()));
    }

    public function testInvalidStepOptionsFailOnCreation(): void
    {
        try {
            new ChainTransformer('eur_amount', [[new CallableFieldTransformer('trim', static fn (mixed $value): mixed => \is_string($value) ? trim($value) : $value), []], [new DecimalTransformer(), ['decimal_separator' => ';']]]);
            self::fail('An exception was expected.');
        } catch (InvalidConfigurationException $exception) {
            self::assertSame('steps[1].options.decimal_separator', $exception->violations()[0]->path);
        }
    }

    public function testAtLeastOneStepIsRequired(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new ChainTransformer('empty', []);
    }

    private function makeContext(): DefaultContext
    {
        return new DefaultContext($this->createStub(DatasetInterface::class), new RowMetadata(), new RowMetadata());
    }
}
