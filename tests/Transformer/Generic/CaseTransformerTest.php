<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Tests\Transformer\Generic;

use Ang3\Component\ETL\Contract\NamedFieldTransformerInterface;
use Ang3\Component\ETL\Transformer\Generic\CaseTransformer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CaseTransformerTest extends TestCase
{
    use TransformerTestTrait;

    /**
     * @return iterable<string, array{mixed, array<string, mixed>, mixed}>
     */
    public static function provideValues(): iterable
    {
        yield 'upper' => ['élodie', ['mode' => 'upper'], 'ÉLODIE'];
        yield 'lower' => ['ÉLODIE', ['mode' => 'lower'], 'élodie'];
        yield 'title' => ["JEAN-PIERRE d'ORMESSON", ['mode' => 'title'], "Jean-Pierre D'Ormesson"];
        yield 'title with custom delimiters' => ['jean-pierre dupont', ['mode' => 'title', 'title_delimiters' => ' '], 'Jean-pierre Dupont'];
        yield 'sentence' => ['FACTURE IMPAYÉE', ['mode' => 'sentence'], 'Facture impayée'];
        yield 'capitalize' => ['élodie DUPONT', ['mode' => 'capitalize'], 'Élodie DUPONT'];
        yield 'null' => [null, ['mode' => 'upper'], null];
    }

    /**
     * @param array<string, mixed> $options
     */
    #[DataProvider('provideValues')]
    public function testValues(mixed $value, array $options, mixed $expected): void
    {
        self::assertSame($expected, $this->transform($value, $options));
    }

    protected function makeTransformer(): NamedFieldTransformerInterface
    {
        return new CaseTransformer();
    }
}
