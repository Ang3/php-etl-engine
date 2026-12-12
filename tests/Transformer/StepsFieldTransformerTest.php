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
use Ang3\Component\ETL\Contract\NamedFieldTransformerInterface;
use Ang3\Component\ETL\Exception\InvalidConfigurationException;
use Ang3\Component\ETL\Exception\UnknownComponentException;
use Ang3\Component\ETL\Metadata\ComponentMetadata;
use Ang3\Component\ETL\Metadata\FieldMetadata;
use Ang3\Component\ETL\Metadata\FieldSourceMetadata;
use Ang3\Component\ETL\Metadata\RowMetadata;
use Ang3\Component\ETL\Options\OptionDefinition;
use Ang3\Component\ETL\Options\OptionsSchema;
use Ang3\Component\ETL\Options\OptionType;
use Ang3\Component\ETL\Processor\DefaultFieldProcessor;
use Ang3\Component\ETL\Registry\ComponentRegistry;
use Ang3\Component\ETL\Registry\FieldTransformerRegistry;
use Ang3\Component\ETL\Resolver\DefaultFieldValueResolver;
use Ang3\Component\ETL\Resolver\DefaultHeaderResolver;
use Ang3\Component\ETL\Tests\Fixtures\CallableFieldTransformer;
use Ang3\Component\ETL\Tests\Fixtures\CallableNamedFieldTransformer;
use Ang3\Component\ETL\Transformer\StepsFieldTransformer;
use PHPUnit\Framework\TestCase;

final class StepsFieldTransformerTest extends TestCase
{
    public function testOnlyFieldsDeclaringStepsAreSupported(): void
    {
        $transformer = new StepsFieldTransformer($this->makeRegistry());

        self::assertTrue($transformer->supports(new FieldMetadata('a', 'string', steps: [new ComponentMetadata('trim')])));
        self::assertFalse($transformer->supports(new FieldMetadata('a', 'string')));
    }

    public function testStepsRunInOrderWithResolvedOptions(): void
    {
        $transformer = new StepsFieldTransformer($this->makeRegistry());
        $field = new FieldMetadata('a', 'string', steps: [
            new ComponentMetadata('trim'),
            new ComponentMetadata('suffix', ['suffix' => '!']),
            new ComponentMetadata('suffix'),
        ]);

        self::assertSame('hello!?', $transformer->transform('  hello  ', $field, $this->makeContext()));
    }

    public function testOptionsAreResolvedOncePerStep(): void
    {
        $calls = 0;
        $counting = new CallableNamedFieldTransformer(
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
        );
        $transformer = new StepsFieldTransformer(new ComponentRegistry([$counting]));
        $field = new FieldMetadata('a', 'string', steps: [new ComponentMetadata('counting', ['flag' => false])]);

        $transformer->transform('x', $field, $this->makeContext());
        $transformer->transform('y', $field, $this->makeContext());

        self::assertSame(1, $calls);
    }

    public function testInvalidOptionsAreReportedWithTheStepPath(): void
    {
        $transformer = new StepsFieldTransformer($this->makeRegistry());
        $field = new FieldMetadata('a', 'string', steps: [
            new ComponentMetadata('trim'),
            new ComponentMetadata('suffix', ['suffix' => 12]),
        ]);

        try {
            $transformer->transform('x', $field, $this->makeContext());
            self::fail('An exception was expected.');
        } catch (InvalidConfigurationException $exception) {
            self::assertSame('steps[1].options.suffix', $exception->violations()[0]->path);
        }
    }

    public function testUnknownStepsFail(): void
    {
        $transformer = new StepsFieldTransformer($this->makeRegistry());

        $this->expectException(UnknownComponentException::class);

        $transformer->transform('x', new FieldMetadata('a', 'string', steps: [new ComponentMetadata('missing')]), $this->makeContext());
    }

    public function testCohabitsWithSupportBasedTransformers(): void
    {
        $registry = new FieldTransformerRegistry();
        $registry->add(new StepsFieldTransformer($this->makeRegistry()));
        $registry->add(new CallableFieldTransformer(static fn (mixed $value): mixed => strtoupper((string) $value)));

        $processor = new DefaultFieldProcessor(new DefaultFieldValueResolver(new DefaultHeaderResolver()), $registry);
        $context = $this->makeContext(['A' => ' a ', 'B' => 'b']);

        $processor->process(new FieldMetadata('a', 'string', source: new FieldSourceMetadata('A'), steps: [new ComponentMetadata('trim')]), $context);
        $processor->process(new FieldMetadata('b', 'string', source: new FieldSourceMetadata('B')), $context);

        self::assertSame('a', $context->getOutput('a'));
        self::assertSame('B', $context->getOutput('b'));
    }

    /**
     * @return ComponentRegistry<NamedFieldTransformerInterface>
     */
    private function makeRegistry(): ComponentRegistry
    {
        return new ComponentRegistry([
            new CallableNamedFieldTransformer('trim', static fn (mixed $value): string => trim((string) $value)),
            new CallableNamedFieldTransformer(
                name: 'suffix',
                transform: static fn (mixed $value, array $options): string => $value.$options['suffix'],
                optionsSchema: new OptionsSchema(new OptionDefinition('suffix', OptionType::String, default: '?')),
            ),
        ], 'transformer');
    }

    /**
     * @param array<string, mixed> $input
     */
    private function makeContext(array $input = []): DefaultContext
    {
        return new DefaultContext($this->createStub(DatasetInterface::class), new RowMetadata($input), new RowMetadata());
    }
}
