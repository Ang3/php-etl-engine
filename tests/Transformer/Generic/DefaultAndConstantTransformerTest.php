<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Tests\Transformer\Generic;

use Ang3\Component\ETL\Context\DefaultContext;
use Ang3\Component\ETL\Contract\DatasetInterface;
use Ang3\Component\ETL\Contract\NamedFieldTransformerInterface;
use Ang3\Component\ETL\Exception\InvalidConfigurationException;
use Ang3\Component\ETL\Metadata\FieldMetadata;
use Ang3\Component\ETL\Metadata\RowMetadata;
use Ang3\Component\ETL\Transformer\Generic\ConstantTransformer;
use Ang3\Component\ETL\Transformer\Generic\DefaultValueTransformer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class DefaultAndConstantTransformerTest extends TestCase
{
    /**
     * @return iterable<string, array{mixed, string, mixed}>
     */
    public static function provideDefaults(): iterable
    {
        yield 'null, when null' => [null, 'null', 'EUR'];
        yield 'empty string, when null' => ['', 'null', ''];
        yield 'empty string, when empty' => ['', 'empty', 'EUR'];
        yield 'empty array, when empty' => [[], 'empty', 'EUR'];
        yield 'blank string, when empty' => [' ', 'empty', ' '];
        yield 'blank string, when blank' => ["\u{00A0} ", 'blank', 'EUR'];
        yield 'zero is a value' => [0, 'blank', 0];
        yield 'value' => ['USD', 'blank', 'USD'];
    }

    #[DataProvider('provideDefaults')]
    public function testDefaultValue(mixed $value, string $when, mixed $expected): void
    {
        self::assertSame($expected, $this->apply(new DefaultValueTransformer(), $value, ['value' => 'EUR', 'when' => $when]));
    }

    public function testDefaultValueIsRequired(): void
    {
        $this->expectException(InvalidConfigurationException::class);

        (new DefaultValueTransformer())->optionsSchema()->resolve([]);
    }

    public function testConstantIgnoresTheInput(): void
    {
        self::assertSame('transfer', $this->apply(new ConstantTransformer(), 'cash', ['value' => 'transfer']));
        self::assertSame(['a' => 1], $this->apply(new ConstantTransformer(), null, ['value' => ['a' => 1]]));
        self::assertNull($this->apply(new ConstantTransformer(), 'x', ['value' => null]));
    }

    /**
     * @param array<string, mixed> $options
     */
    private function apply(NamedFieldTransformerInterface $transformer, mixed $value, array $options): mixed
    {
        $context = new DefaultContext($this->createStub(DatasetInterface::class), new RowMetadata(), new RowMetadata());

        return $transformer->transform($value, $transformer->optionsSchema()->resolve($options), new FieldMetadata('field', 'mixed'), $context);
    }
}
