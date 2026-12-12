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
use Ang3\Component\ETL\Contract\Enum\EtlErrorCode;
use Ang3\Component\ETL\Contract\FieldTransformerInterface;
use Ang3\Component\ETL\Exception\EtlException;
use Ang3\Component\ETL\Metadata\FieldMetadata;
use Ang3\Component\ETL\Metadata\RowMetadata;
use Ang3\Component\ETL\Options\OptionsSchema;
use Ang3\Component\ETL\Rule\Condition;
use Ang3\Component\ETL\Transformer\Generic\BooleanTransformer;
use Ang3\Component\ETL\Transformer\Generic\CleanTransformer;
use Ang3\Component\ETL\Transformer\Generic\DateTransformer;
use Ang3\Component\ETL\Transformer\Generic\MapTransformer;
use Ang3\Component\ETL\Transformer\Generic\NumberTransformer;
use Ang3\Component\ETL\Transformer\Generic\StringHelper;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Real-life dirty values: broken encodings, invisible characters, typographic punctuation, decorations...
 */
final class DirtyDataTest extends TestCase
{
    /**
     * @return iterable<string, array{mixed, array<string, mixed>, mixed}>
     */
    public static function provideCleanValues(): iterable
    {
        yield 'Windows-1252 bytes converted' => ["\xC9lodie Caf\xE9", [], 'Élodie Café'];
        yield 'invalid bytes stripped' => ["Caf\xE9", ['invalid_utf8' => 'strip'], 'Caf'];
        yield 'invalid bytes kept' => ["Caf\xE9", ['invalid_utf8' => 'keep'], "Caf\xE9"];
        yield 'zero width characters removed, not spaced' => ["ab\u{200B}c\u{00AD}d", [], 'abcd'];
        yield 'byte order mark and no-break spaces' => ["\u{FEFF}\u{00A0}Paris\u{202F}", [], 'Paris'];
        yield 'typographic punctuation' => ["l\u{2019}\u{00AB}\u{00A0}offre\u{00A0}\u{00BB} \u{2013} fin\u{2026}", ['normalize_punctuation' => true, 'collapse_whitespace' => true], "l'\" offre \" - fin..."];
        yield 'spreadsheet text marker' => ["'0123", ['strip_leading_apostrophe' => true], '0123'];
        yield 'everything at once' => ["\u{FEFF} N/A \u{200B}", ['null_values' => ['n/a']], null];
    }

    /**
     * @param array<string, mixed> $options
     */
    #[DataProvider('provideCleanValues')]
    public function testClean(mixed $value, array $options, mixed $expected): void
    {
        self::assertSame($expected, $this->apply(new CleanTransformer(), $value, $options));
    }

    /**
     * @return iterable<string, array{mixed, array<string, mixed>, mixed}>
     */
    public static function provideNumbers(): iterable
    {
        yield 'typographic minus sign' => ["\u{2212}12,50", ['decimal_separator' => ','], -12.5];
        yield 'en dash and space' => ["\u{2013} 12", [], -12];
        yield 'leading currency code' => ['EUR 1 234,50', ['decimal_separator' => ','], 1234.5];
        yield 'trailing lowercase currency code' => ['1 234,50 eur', ['decimal_separator' => ','], 1234.5];
        yield 'Windows-1252 euro sign' => ["12,50 \x80", ['decimal_separator' => ','], 12.5];
        yield 'typographic apostrophe as thousands separator' => ["1\u{2019}234.50", ['thousands_separators' => ["'"]], 1234.5];
        yield 'invisible characters' => ["\u{FEFF}1\u{200B}234", [], 1234];
        yield 'blank' => ["\u{00A0} ", [], null];
    }

    /**
     * @param array<string, mixed> $options
     */
    #[DataProvider('provideNumbers')]
    public function testNumbers(mixed $value, array $options, mixed $expected): void
    {
        self::assertSame($expected, $this->apply(new NumberTransformer(), $value, $options));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function provideDecorationOnlyNumbers(): iterable
    {
        yield 'currency code alone' => ['USD'];
        yield 'currency symbol alone' => ['€'];
        yield 'word containing a currency code' => ['EURO'];
    }

    #[DataProvider('provideDecorationOnlyNumbers')]
    public function testDecorationOnlyIsNotAnEmptyNumber(string $value): void
    {
        self::assertSame(EtlErrorCode::InvalidNumber, $this->error(new NumberTransformer(), $value)->errorCode());
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function provideDates(): iterable
    {
        yield 'spaces around separators' => ['15 / 01 / 2024', 'd/m/Y'];
        yield 'repeated and no-break spaces' => ["15/01/2024\u{00A0}\u{00A0} 10:00", 'd/m/Y H:i'];
        yield 'typographic dashes' => ["15\u{2013}01\u{2013}2024", 'd-m-Y'];
        yield 'invisible characters' => ["\u{FEFF}15/01/2024\u{200B}", 'd/m/Y'];
        yield 'invalid bytes' => ["15/01/2024\xA0", 'd/m/Y'];
    }

    #[DataProvider('provideDates')]
    public function testDates(string $value, string $format): void
    {
        $date = $this->apply(new DateTransformer(), $value, ['formats' => [$format]]);

        self::assertInstanceOf(\DateTimeImmutable::class, $date);
        self::assertSame('2024-01-15', $date->format('Y-m-d'));
    }

    public function testMapIgnoresAccentsAndInnerSpaces(): void
    {
        $options = ['map' => ['Détail ligne' => 'line'], 'ignore_accents' => true];

        self::assertSame('line', $this->apply(new MapTransformer(), "  DETAIL\u{00A0}  LIGNE ", $options));
    }

    public function testBooleanIgnoresAccentsAndUnicodeSpaces(): void
    {
        $options = ['true_values' => ['vrai'], 'false_values' => ['faux'], 'ignore_accents' => true];

        self::assertTrue($this->apply(new BooleanTransformer(), "\u{00A0}Vr\u{00E2}i\u{200B}", $options));
    }

    public function testConditionIgnoresAccents(): void
    {
        $context = new DefaultContext($this->createStub(DatasetInterface::class), new RowMetadata(['type' => "Soci\u{00E9}t\u{00E9}  anonyme"]), new RowMetadata());
        $options = (new OptionsSchema(...Condition::optionDefinitions()))->resolve(['field' => 'type', 'value' => 'societe anonyme', 'ignore_accents' => true]);

        self::assertTrue(Condition::matches($options, $context));
    }

    public function testAccentsAreRemovedWithoutIntl(): void
    {
        self::assertSame('Elodie Cafe OEuvre Lodz', StringHelper::removeAccents('Élodie Café Œuvre Łódź', useIntl: false));
        self::assertSame('Elodie Cafe', StringHelper::removeAccents('Élodie Café'));
    }

    /**
     * @param array<string, mixed> $options
     */
    private function apply(FieldTransformerInterface $transformer, mixed $value, array $options = []): mixed
    {
        $context = new DefaultContext($this->createStub(DatasetInterface::class), new RowMetadata(), new RowMetadata());

        return $transformer->transform($value, $transformer->optionsSchema()->resolve($options), new FieldMetadata('field'), $context);
    }

    /**
     * @param array<string, mixed> $options
     */
    private function error(FieldTransformerInterface $transformer, mixed $value, array $options = []): EtlException
    {
        try {
            $this->apply($transformer, $value, $options);
        } catch (EtlException $exception) {
            return $exception;
        }

        self::fail('The transformation was expected to fail.');
    }
}
