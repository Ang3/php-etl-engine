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
use Ang3\Component\ETL\Exception\InvalidFieldValueException;
use Ang3\Component\ETL\Exception\ValidationEtlException;
use Ang3\Component\ETL\Transformer\Generic\NumberTransformer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class NumberTransformerTest extends TestCase
{
    use TransformerTestTrait;

    /**
     * @return iterable<string, array{mixed, array<string, mixed>, mixed}>
     */
    public static function provideValidNumbers(): iterable
    {
        yield 'integer string' => ['42', [], 42];
        yield 'decimal string' => ['19.99', [], 19.99];
        yield 'comma decimal' => ['19,99', ['decimal_separator' => ','], 19.99];
        yield 'spaces and currency' => [" 1 234,50\u{00A0}€ ", ['decimal_separator' => ','], 1234.5];
        yield 'narrow no-break space' => ["1\u{202F}234", [], 1234];
        yield 'thousands separators' => ['1,234,567.89', ['thousands_separators' => [',']], 1234567.89];
        yield 'swiss notation' => ["1'234.50", ['thousands_separators' => ["'"]], 1234.5];
        yield 'auto both separators' => ['1.234,56', ['decimal_separator' => 'auto'], 1234.56];
        yield 'auto repeated separator' => ['1.234.567', ['decimal_separator' => 'auto'], 1234567];
        yield 'auto single separator' => ['12,5', ['decimal_separator' => 'auto'], 12.5];
        yield 'leading minus' => ['-12.5', [], -12.5];
        yield 'trailing minus' => ['12,50-', ['decimal_separator' => ','], -12.5];
        yield 'parentheses' => ['(12.50)', [], -12.5];
        yield 'leading plus' => ['+3', [], 3];
        yield 'leading dot' => ['.5', [], 0.5];
        yield 'negative zero' => ['-0', [], 0];
        yield 'percent stripped' => ['12.5%', ['strip_characters' => ['%']], 12.5];
        yield 'exponent' => ['1.5E3', ['allow_exponent' => true], 1500];
        yield 'negative exponent' => ['15e-1', ['allow_exponent' => true], 1.5];
        yield 'integer input' => [1999, [], 1999];
        yield 'float input' => [19.99, [], 19.99];
        yield 'empty string' => ['  ', [], null];
        yield 'null' => [null, [], null];
        yield 'input scale' => ['1999', ['input_scale' => 2], 19.99];
        yield 'minor units' => ['19,99', ['decimal_separator' => ',', 'minor_units' => 2], 1999];
        yield 'minor units from float' => [19.99, ['minor_units' => 2], 1999];
        yield 'minor units negative' => ['-0.5', ['minor_units' => 2], -50];
        yield 'minor units from scaled input' => ['1999', ['input_scale' => 2, 'minor_units' => 2], 1999];
        yield 'precision half up' => ['2.345', ['precision' => 2, 'rounding' => 'half_up'], 2.35];
        yield 'precision half even' => ['2.345', ['precision' => 2, 'rounding' => 'half_even'], 2.34];
        yield 'precision half even odd' => ['2.355', ['precision' => 2, 'rounding' => 'half_even'], 2.36];
        yield 'rounding down' => ['2.349', ['precision' => 2, 'rounding' => 'down'], 2.34];
        yield 'rounding up' => ['2.341', ['precision' => 2, 'rounding' => 'up'], 2.35];
        yield 'rounding carries' => ['9.999', ['precision' => 2, 'rounding' => 'half_up'], 10];
        yield 'trailing zeros do not need rounding' => ['19.9900', ['minor_units' => 2], 1999];
        yield 'output int' => ['12.0', ['output' => 'int'], 12];
        yield 'output int rounded' => ['12.5', ['output' => 'int', 'rounding' => 'half_up'], 13];
        yield 'output float' => ['12', ['output' => 'float'], 12.0];
        yield 'output string' => ['1 234,50', ['decimal_separator' => ',', 'output' => 'string'], '1234.5'];
        yield 'output string with precision' => ['3,1', ['decimal_separator' => ',', 'output' => 'string', 'precision' => 3], '3.100'];
        yield 'exact large decimal string' => ['123456789012345678.123456789', ['output' => 'string'], '123456789012345678.123456789'];
        yield 'too large for int becomes float' => ['99999999999999999999', [], 1.0E20];
    }

    /**
     * @param array<string, mixed> $options
     */
    #[DataProvider('provideValidNumbers')]
    public function testValidNumbers(mixed $value, array $options, mixed $expected): void
    {
        self::assertSame($expected, $this->transform($value, $options));
    }

    /**
     * @return iterable<string, array{mixed, array<string, mixed>}>
     */
    public static function provideInvalidNumbers(): iterable
    {
        yield 'letters' => ['12a', []];
        yield 'comma with dot separator' => ['1,5', []];
        yield 'two decimal separators' => ['1.2.3', []];
        yield 'negative not allowed' => ['-1', ['allow_negative' => false]];
        yield 'trailing minus not allowed' => ['1-', ['allow_trailing_minus' => false]];
        yield 'parentheses not allowed' => ['(1)', ['allow_parentheses' => false]];
        yield 'leading plus not allowed' => ['+1', ['allow_leading_plus' => false]];
        yield 'exponent not allowed' => ['1E3', []];
        yield 'too many decimals' => ['19.999', ['minor_units' => 2]];
        yield 'decimals for int output' => ['12.5', ['output' => 'int']];
        yield 'below min' => ['-1', ['min' => 0]];
        yield 'above max' => ['101', ['max' => 100]];
        yield 'too large for int' => ['99999999999999999999', ['output' => 'int']];
        yield 'boolean' => [true, []];
        yield 'infinite' => [INF, []];
    }

    /**
     * @param array<string, mixed> $options
     */
    #[DataProvider('provideInvalidNumbers')]
    public function testInvalidNumbers(mixed $value, array $options): void
    {
        $exception = $this->transformError($value, $options);

        self::assertInstanceOf(InvalidFieldValueException::class, $exception);
        self::assertInstanceOf(ValidationEtlException::class, $exception);
        self::assertSame(EtlErrorCode::InvalidNumber, $exception->errorCode());
        self::assertSame('number', $exception->errorParameters()['transformer']);
    }

    public function testErrorDetailsAreStructured(): void
    {
        $exception = $this->transformError('1,5');

        self::assertSame([
            'field' => 'field',
            'type' => 'mixed',
            'value' => '1,5',
            'transformer' => 'number',
            'expected' => 'a number with "." as decimal separator',
        ], $exception->errorParameters());
    }

    protected function makeTransformer(): NamedFieldTransformerInterface
    {
        return new NumberTransformer();
    }
}
