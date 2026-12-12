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
use Ang3\Component\ETL\Exception\InvalidConfigurationException;
use Ang3\Component\ETL\Transformer\Generic\DateTransformer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class DateTransformerTest extends TestCase
{
    use TransformerTestTrait;

    /**
     * @return iterable<string, array{mixed, array<string, mixed>, string}>
     */
    public static function provideValidDates(): iterable
    {
        yield 'date only, no current time' => ['15/01/2024', ['formats' => ['d/m/Y']], '2024-01-15T00:00:00+00:00'];
        yield 'date and time' => ['15/01/2024 14:30', ['formats' => ['d/m/Y H:i']], '2024-01-15T14:30:00+00:00'];
        yield 'date and time with seconds' => ['15/01/2024 14:30:05', ['formats' => ['d/m/Y H:i:s']], '2024-01-15T14:30:05+00:00'];
        yield 'first matching format wins' => ['2024-01-15', ['formats' => ['d/m/Y', 'Y-m-d']], '2024-01-15T00:00:00+00:00'];
        yield 'date with or without time' => ['15/01/2024', ['formats' => ['d/m/Y H:i:s', 'd/m/Y']], '2024-01-15T00:00:00+00:00'];
        yield 'compact format' => ['20240115', ['formats' => ['Ymd']], '2024-01-15T00:00:00+00:00'];
        yield 'integer read as string' => [20240115, ['formats' => ['Ymd']], '2024-01-15T00:00:00+00:00'];
        yield 'two-digit year' => ['15.01.24', ['formats' => ['d.m.y']], '2024-01-15T00:00:00+00:00'];
        yield 'us format' => ['1/5/2024', ['formats' => ['n/j/Y']], '2024-01-05T00:00:00+00:00'];
        yield 'explicit offset' => ['2024-01-15T10:00:00+02:00', ['formats' => [\DateTimeInterface::ATOM]], '2024-01-15T10:00:00+02:00'];
        yield 'input timezone' => ['15/01/2024 10:00', ['formats' => ['d/m/Y H:i'], 'timezone' => 'Europe/Paris'], '2024-01-15T10:00:00+01:00'];
        yield 'output timezone' => ['15/01/2024 10:00', ['formats' => ['d/m/Y H:i'], 'output_timezone' => 'Europe/Paris'], '2024-01-15T11:00:00+01:00'];
        yield 'localized month names' => ['15 janvier 2024', ['formats' => ['j F Y'], 'replacements' => ['janvier' => 'January']], '2024-01-15T00:00:00+00:00'];
        yield 'time noon' => ['15/01/2024', ['formats' => ['d/m/Y'], 'time' => 'noon'], '2024-01-15T12:00:00+00:00'];
        yield 'time end of day' => ['15/01/2024', ['formats' => ['d/m/Y'], 'time' => 'end_of_day'], '2024-01-15T23:59:59+00:00'];
        yield 'time start of day' => ['15/01/2024 18:00', ['formats' => ['d/m/Y H:i'], 'time' => 'start_of_day'], '2024-01-15T00:00:00+00:00'];
        yield 'explicit time' => ['15/01/2024', ['formats' => ['d/m/Y'], 'time' => '08:30'], '2024-01-15T08:30:00+00:00'];
        yield 'explicit time with seconds' => ['15/01/2024', ['formats' => ['d/m/Y'], 'time' => '08:30:15'], '2024-01-15T08:30:15+00:00'];
        yield 'serial 1900' => [45306, ['spreadsheet_serial' => '1900'], '2024-01-15T00:00:00+00:00'];
        yield 'serial 1900 with time' => [45306.75, ['spreadsheet_serial' => '1900'], '2024-01-15T18:00:00+00:00'];
        yield 'serial 1900 before the leap year bug' => [59, ['spreadsheet_serial' => '1900'], '1900-02-28T00:00:00+00:00'];
        yield 'serial 1900 after the leap year bug' => [61, ['spreadsheet_serial' => '1900'], '1900-03-01T00:00:00+00:00'];
        yield 'serial 1904' => [43844, ['spreadsheet_serial' => '1904'], '2024-01-15T00:00:00+00:00'];
        yield 'serial as string' => ['45306,5', ['formats' => ['d/m/Y'], 'spreadsheet_serial' => '1900'], '2024-01-15T12:00:00+00:00'];
        yield 'native fallback' => ['2024-01-15 10:00', ['native_fallback' => true], '2024-01-15T10:00:00+00:00'];
        yield 'not strict accepts overflow' => ['31/02/2024', ['formats' => ['d/m/Y'], 'strict' => false], '2024-03-02T00:00:00+00:00'];
        yield 'within bounds' => ['15/01/2024', ['formats' => ['d/m/Y'], 'min' => '2000-01-01', 'max' => '2100-01-01'], '2024-01-15T00:00:00+00:00'];
    }

    /**
     * @param array<string, mixed> $options
     */
    #[DataProvider('provideValidDates')]
    public function testValidDates(mixed $value, array $options, string $expected): void
    {
        $date = $this->transform($value, $options);

        self::assertInstanceOf(\DateTimeImmutable::class, $date);
        self::assertSame($expected, $date->format(\DateTimeInterface::ATOM));
    }

    public function testDateTimeInstancesAreUsedAsIs(): void
    {
        $date = $this->transform(new \DateTime('2024-01-15 10:00:00', new \DateTimeZone('UTC')));

        self::assertInstanceOf(\DateTimeImmutable::class, $date);
        self::assertSame('2024-01-15T10:00:00+00:00', $date->format(\DateTimeInterface::ATOM));
    }

    public function testEmptyValuesAreNull(): void
    {
        self::assertNull($this->transform(null, ['formats' => ['d/m/Y']]));
        self::assertNull($this->transform('  ', ['formats' => ['d/m/Y']]));
    }

    public function testOutputs(): void
    {
        self::assertSame('15/01/2024', $this->transform('2024-01-15', ['formats' => ['Y-m-d'], 'output' => 'string', 'output_format' => 'd/m/Y']));
        self::assertSame(1705276800, $this->transform('2024-01-15', ['formats' => ['Y-m-d'], 'output' => 'timestamp']));
    }

    /**
     * @return iterable<string, array{mixed, array<string, mixed>}>
     */
    public static function provideInvalidDates(): iterable
    {
        yield 'no matching format' => ['2024-01-15', ['formats' => ['d/m/Y']]];
        yield 'overflowing day' => ['31/02/2024', ['formats' => ['d/m/Y']]];
        yield 'overflowing month' => ['15/13/2024', ['formats' => ['d/m/Y']]];
        yield 'trailing data' => ['15/01/2024 10:00', ['formats' => ['d/m/Y']]];
        yield 'serial below 1' => [0, ['spreadsheet_serial' => '1900']];
        yield 'nonexistent 1900-02-29' => [60, ['spreadsheet_serial' => '1900']];
        yield 'integer without serial' => [45306, ['formats' => ['d/m/Y']]];
        yield 'before min' => ['15/01/1850', ['formats' => ['d/m/Y'], 'min' => '1900-01-01']];
        yield 'after max' => ['15/01/2200', ['formats' => ['d/m/Y'], 'max' => '2100-01-01']];
        yield 'native fallback failure' => ['not a date', ['native_fallback' => true]];
    }

    /**
     * @param array<string, mixed> $options
     */
    #[DataProvider('provideInvalidDates')]
    public function testInvalidDates(mixed $value, array $options): void
    {
        $exception = $this->transformError($value, $options);

        self::assertSame(EtlErrorCode::InvalidDate, $exception->errorCode());
        self::assertSame('date', $exception->errorParameters()['transformer']);
    }

    public function testExpectedFormatsAreReported(): void
    {
        $exception = $this->transformError('2024-01-15', ['formats' => ['d/m/Y', 'd/m/Y H:i']]);

        self::assertSame('d/m/Y | d/m/Y H:i', $exception->errorParameters()['expected']);
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function provideInvalidOptions(): iterable
    {
        yield 'timezone' => [['timezone' => 'Mars/Olympus'], 'timezone'];
        yield 'output timezone' => [['output_timezone' => 'Nowhere'], 'output_timezone'];
        yield 'time' => [['time' => '25:00'], 'time'];
        yield 'spreadsheet system' => [['spreadsheet_serial' => '1910'], 'spreadsheet_serial'];
        yield 'min' => [['min' => 'not a date'], 'min'];
    }

    /**
     * @param array<string, mixed> $options
     */
    #[DataProvider('provideInvalidOptions')]
    public function testInvalidOptions(array $options, string $path): void
    {
        try {
            $this->makeTransformer()->optionsSchema()->resolve($options);
            self::fail('The options were expected to be invalid.');
        } catch (InvalidConfigurationException $exception) {
            self::assertSame($path, $exception->violations()[0]->path);
        }
    }

    protected function makeTransformer(): NamedFieldTransformerInterface
    {
        return new DateTransformer();
    }
}
