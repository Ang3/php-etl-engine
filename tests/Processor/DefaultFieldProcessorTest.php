<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Tests\Processor;

use Ang3\Component\ETL\Context\DefaultContext;
use Ang3\Component\ETL\Contract\ContextInterface;
use Ang3\Component\ETL\Contract\DatasetInterface;
use Ang3\Component\ETL\Contract\Enum\ErrorStage;
use Ang3\Component\ETL\Contract\FieldTransformerInterface;
use Ang3\Component\ETL\Exception\FieldProcessingException;
use Ang3\Component\ETL\Exception\InvalidConfigurationException;
use Ang3\Component\ETL\Exception\MissingRequiredFieldValueException;
use Ang3\Component\ETL\Exception\UnknownComponentException;
use Ang3\Component\ETL\Metadata\ComponentMetadata;
use Ang3\Component\ETL\Metadata\FieldMetadata;
use Ang3\Component\ETL\Metadata\RowMetadata;
use Ang3\Component\ETL\Options\OptionDefinition;
use Ang3\Component\ETL\Options\OptionsSchema;
use Ang3\Component\ETL\Options\OptionType;
use Ang3\Component\ETL\Processor\DefaultFieldProcessor;
use Ang3\Component\ETL\Registry\ComponentRegistry;
use Ang3\Component\ETL\Tests\Fixtures\CallableFieldTransformer;
use Ang3\Component\ETL\Tests\Fixtures\CallableFieldValueResolver;
use PHPUnit\Framework\TestCase;

final class DefaultFieldProcessorTest extends TestCase
{
    public function testFieldWithoutStepKeepsTheResolvedValue(): void
    {
        $processor = new DefaultFieldProcessor(new CallableFieldValueResolver(static fn () => ' raw '), $this->makeRegistry());
        $context = $this->makeContext();

        $processor->process(new FieldMetadata('amount'), $context);

        self::assertSame(' raw ', $context->getOutput('amount'));
    }

    public function testStepsRunInOrderWithResolvedOptions(): void
    {
        $processor = new DefaultFieldProcessor(new CallableFieldValueResolver(static fn () => '  hello  '), $this->makeRegistry());
        $context = $this->makeContext();

        $processor->process(new FieldMetadata('greeting', steps: [
            new ComponentMetadata('trim'),
            new ComponentMetadata('suffix', ['suffix' => '!']),
            new ComponentMetadata('suffix'),
        ]), $context);

        self::assertSame('hello!?', $context->getOutput('greeting'));
    }

    public function testOptionsAreResolvedOncePerStep(): void
    {
        $calls = 0;
        $registry = new ComponentRegistry([new CallableFieldTransformer(
            name: 'counting',
            transform: static fn (mixed $value): mixed => $value,
            optionsSchema: new OptionsSchema(new OptionDefinition(
                name: 'flag',
                type: OptionType::Bool,
                default: true,
                validator: static function () use (&$calls): ?string {
                    ++$calls;

                    return null;
                },
            )),
        )]);
        $processor = new DefaultFieldProcessor(new CallableFieldValueResolver(static fn () => 'x'), $registry);
        $field = new FieldMetadata('a', steps: [new ComponentMetadata('counting', ['flag' => false])]);

        $processor->process($field, $this->makeContext());
        $processor->process($field, $this->makeContext());

        self::assertSame(1, $calls);
    }

    public function testInvalidStepOptionsAreReportedWithTheStepPath(): void
    {
        $processor = new DefaultFieldProcessor(new CallableFieldValueResolver(static fn () => 'x'), $this->makeRegistry());

        try {
            $processor->process(new FieldMetadata('a', steps: [new ComponentMetadata('trim'), new ComponentMetadata('suffix', ['suffix' => 12])]), $this->makeContext());
            self::fail('An exception was expected.');
        } catch (InvalidConfigurationException $exception) {
            self::assertSame('steps[1].options.suffix', $exception->violations()[0]->path);
        }
    }

    public function testUnknownStepsFail(): void
    {
        $processor = new DefaultFieldProcessor(new CallableFieldValueResolver(static fn () => 'x'), $this->makeRegistry());

        $this->expectException(UnknownComponentException::class);

        $processor->process(new FieldMetadata('a', steps: [new ComponentMetadata('missing')]), $this->makeContext());
    }

    public function testWrapsAnUnexpectedResolutionFailure(): void
    {
        $field = new FieldMetadata('amount');
        $resolver = new CallableFieldValueResolver(static function (): mixed {
            throw new \RuntimeException('resolution boom');
        });

        try {
            (new DefaultFieldProcessor($resolver, $this->makeRegistry()))->process($field, $this->makeContext());
            self::fail('Expected a FieldProcessingException.');
        } catch (FieldProcessingException $e) {
            self::assertSame(ErrorStage::FieldResolution, $e->stage());
            self::assertSame($field, $e->field());
            self::assertNull($e->step());
            self::assertInstanceOf(\RuntimeException::class, $e->getPrevious());
        }
    }

    public function testLeavesAnEtlExceptionRaisedDuringResolutionUntouched(): void
    {
        $field = new FieldMetadata('amount');
        $resolver = new CallableFieldValueResolver(static function () use ($field): mixed {
            throw new MissingRequiredFieldValueException($field);
        });

        $this->expectException(MissingRequiredFieldValueException::class);

        (new DefaultFieldProcessor($resolver, $this->makeRegistry()))->process($field, $this->makeContext());
    }

    public function testWrapsAnUnexpectedTransformationFailureWithTheStep(): void
    {
        $registry = $this->makeRegistry([new CallableFieldTransformer('boom', static function (): mixed {
            throw new \RuntimeException('transform boom');
        })]);
        $processor = new DefaultFieldProcessor(new CallableFieldValueResolver(static fn () => ' value '), $registry);

        try {
            $processor->process(new FieldMetadata('amount', steps: [new ComponentMetadata('trim'), new ComponentMetadata('boom')]), $this->makeContext());
            self::fail('Expected a FieldProcessingException.');
        } catch (FieldProcessingException $e) {
            self::assertSame(ErrorStage::FieldTransformation, $e->stage());
            self::assertSame(' value ', $e->rawValue());
            self::assertSame(1, $e->step());
            self::assertSame('boom', $e->transformer());
            self::assertSame('Unexpected error while processing field "amount" at stage "field_transformation" (step #1 "boom").', $e->getMessage());
        }
    }

    /**
     * @param list<FieldTransformerInterface> $additional
     *
     * @return ComponentRegistry<FieldTransformerInterface>
     */
    private function makeRegistry(array $additional = []): ComponentRegistry
    {
        return new ComponentRegistry([
            new CallableFieldTransformer('trim', static fn (mixed $value): string => trim((string) $value)),
            new CallableFieldTransformer(
                name: 'suffix',
                transform: static fn (mixed $value, array $options): string => $value.$options['suffix'],
                optionsSchema: new OptionsSchema(new OptionDefinition('suffix', OptionType::String, default: '?')),
            ),
            ...$additional,
        ], 'transformer');
    }

    private function makeContext(): ContextInterface
    {
        return new DefaultContext($this->createStub(DatasetInterface::class), new RowMetadata(), new RowMetadata());
    }
}
