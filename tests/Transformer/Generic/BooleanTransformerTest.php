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
use Ang3\Component\ETL\Transformer\Generic\BooleanTransformer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class BooleanTransformerTest extends TestCase
{
    use TransformerTestTrait;

    /**
     * @return iterable<string, array{mixed, array<string, mixed>, mixed}>
     */
    public static function provideValues(): iterable
    {
        yield 'true string' => ['Yes', [], true];
        yield 'false string' => [' off ', [], false];
        yield 'integer one' => [1, [], true];
        yield 'integer zero' => [0, [], false];
        yield 'boolean' => [false, [], false];
        yield 'custom values' => ['Oui', ['true_values' => ['oui', 'o'], 'false_values' => ['non', 'n']], true];
        yield 'case sensitive' => ['OUI', ['true_values' => ['OUI'], 'case_sensitive' => true], true];
        yield 'empty is null' => ['', [], null];
        yield 'null is null' => [null, [], null];
        yield 'empty is false' => [' ', ['empty' => 'false'], false];
        yield 'unknown is null' => ['maybe', ['unknown' => 'null'], null];
        yield 'unknown is false' => ['maybe', ['unknown' => 'false'], false];
    }

    /**
     * @param array<string, mixed> $options
     */
    #[DataProvider('provideValues')]
    public function testValues(mixed $value, array $options, mixed $expected): void
    {
        self::assertSame($expected, $this->transform($value, $options));
    }

    public function testErrors(): void
    {
        self::assertSame(EtlErrorCode::InvalidBoolean, $this->transformError('maybe')->errorCode());
        self::assertSame(EtlErrorCode::InvalidBoolean, $this->transformError('', ['empty' => 'error'])->errorCode());
        self::assertSame(EtlErrorCode::InvalidBoolean, $this->transformError('OUI', ['true_values' => ['oui'], 'case_sensitive' => true])->errorCode());
    }

    protected function makeTransformer(): NamedFieldTransformerInterface
    {
        return new BooleanTransformer();
    }
}
