<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Tests\Transformer\Generic;

use Ang3\Component\ETL\Contract\Enum\EtlErrorCode;
use Ang3\Component\ETL\Contract\NamedFieldTransformerInterface;
use Ang3\Component\ETL\Transformer\Generic\MapTransformer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class MapTransformerTest extends TestCase
{
    use TransformerTestTrait;

    private const MAP = ['1-Global' => 'record', 'Détail' => 'piece', '0' => 'zero'];

    /**
     * @return iterable<string, array{mixed, array<string, mixed>, mixed}>
     */
    public static function provideValues(): iterable
    {
        yield 'exact' => ['1-Global', [], 'record'];
        yield 'case insensitive and trimmed' => ['  détail ', [], 'piece'];
        yield 'numeric key' => [0, [], 'zero'];
        yield 'unknown passes' => ['Other', ['unknown' => 'pass'], 'Other'];
        yield 'unknown defaults' => ['Other', ['unknown' => 'default', 'default' => 'piece'], 'piece'];
        yield 'unknown nulls' => ['Other', ['unknown' => 'null'], null];
        yield 'null' => [null, [], null];
    }

    /**
     * @param array<string, mixed> $options
     */
    #[DataProvider('provideValues')]
    public function testValues(mixed $value, array $options, mixed $expected): void
    {
        self::assertSame($expected, $this->transform($value, ['map' => self::MAP] + $options));
    }

    public function testCaseSensitiveComparison(): void
    {
        self::assertSame('Détail', $this->transform('Détail', ['map' => ['détail' => 'piece'], 'case_sensitive' => true, 'unknown' => 'pass']));
    }

    public function testUnknownValuesFailByDefault(): void
    {
        $exception = $this->transformError('Other', ['map' => self::MAP]);

        self::assertSame(EtlErrorCode::UnmappedValue, $exception->errorCode());
        self::assertSame('map', $exception->errorParameters()['transformer']);
    }

    protected function makeTransformer(): NamedFieldTransformerInterface
    {
        return new MapTransformer();
    }
}
