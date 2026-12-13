<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Tests\Column;

use Ang3\Component\ETL\Column\ColumnMatcher;
use Ang3\Component\ETL\Column\ColumnNormalizer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ColumnMatchingTest extends TestCase
{
    /**
     * @return iterable<string, array{ColumnNormalizer, string, string}>
     */
    public static function provideNormalizations(): iterable
    {
        $default = new ColumnNormalizer();

        yield 'trimmed and lower-cased' => [$default, '  Order ID ', 'order id'];
        yield 'inner and Unicode spaces' => [$default, "Order\u{00A0}\u{00A0} ID", 'order id'];
        yield 'invisible characters' => [$default, "\u{FEFF}Order\u{200B} ID", 'order id'];
        yield 'accents' => [$default, 'Numéro de commande', 'numero de commande'];
        yield 'separators kept by default' => [$default, 'order_id', 'order_id'];
        yield 'separators as spaces' => [new ColumnNormalizer(separatorsAsSpaces: true), 'order_id-ref.2', 'order id ref 2'];
        yield 'case sensitive' => [new ColumnNormalizer(caseSensitive: true), ' Order ID', 'Order ID'];
        yield 'accents kept' => [new ColumnNormalizer(ignoreAccents: false), 'Numéro', 'numéro'];
    }

    #[DataProvider('provideNormalizations')]
    public function testNormalization(ColumnNormalizer $normalizer, string $column, string $expected): void
    {
        self::assertSame($expected, $normalizer->normalize($column));
    }

    public function testCandidatesAreTriedInOrderExactThenNormalized(): void
    {
        $matcher = new ColumnMatcher();
        $columns = ['ORDER ID', 'order_id', 'Total'];
        $lookup = $matcher->lookup(['Order ID', 'order_id'], $this->exists($columns), $matcher->index($columns));

        // "Order ID" is not there exactly, but matches "ORDER ID" once normalized: the first candidate wins
        self::assertSame('ORDER ID', $lookup->column);
        self::assertSame(['ORDER ID', 'order_id'], $lookup->found);
        self::assertFalse($lookup->isAmbiguous());
    }

    public function testExactNameIsPreferredForTheSameCandidate(): void
    {
        $matcher = new ColumnMatcher();
        $columns = ['NAME', 'Name'];
        $lookup = $matcher->lookup(['Name'], $this->exists($columns), $matcher->index($columns));

        self::assertSame('Name', $lookup->column);
    }

    public function testAmbiguityIsNeverResolvedSilently(): void
    {
        $matcher = new ColumnMatcher();
        $columns = ['NAME', 'name ', 'Label'];
        $lookup = $matcher->lookup(['Name', 'Label'], $this->exists($columns), $matcher->index($columns));

        self::assertNull($lookup->column);
        self::assertTrue($lookup->isAmbiguous());
        self::assertSame(['NAME', 'name '], $lookup->ambiguous);
    }

    public function testNothingFound(): void
    {
        $matcher = new ColumnMatcher();
        $lookup = $matcher->lookup(['Missing'], $this->exists(['A']), $matcher->index(['A']));

        self::assertNull($lookup->column);
        self::assertSame([], $lookup->found);
        self::assertFalse($lookup->isAmbiguous());
    }

    /**
     * @param list<string> $columns
     *
     * @return \Closure(string): bool
     */
    private function exists(array $columns): \Closure
    {
        return static fn (string $column): bool => \in_array($column, $columns, true);
    }

    public function testAccentsAreRemovedFromTheLatinLettersOnly(): void
    {
        self::assertSame('Elodie Ore', \Ang3\Component\ETL\Text\StringHelper::removeAccents('Élodie Øre'));
        // Untransliterable Latin letters and other scripts are kept, never replaced by "?" or "*"
        self::assertSame('Əliyev が', \Ang3\Component\ETL\Text\StringHelper::removeAccents('Əliyev が'));
    }
}
