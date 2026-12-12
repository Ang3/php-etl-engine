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
use Ang3\Component\ETL\Exception\EtlException;
use Ang3\Component\ETL\Exception\InvalidConfigurationException;
use Ang3\Component\ETL\Transformer\Generic\TemplateTransformer;
use PHPUnit\Framework\TestCase;

final class TemplateTransformerTest extends TestCase
{
    use TransformerTestTrait;

    public function testPlaceholdersReadProcessedFieldsThenInputColumns(): void
    {
        self::assertSame(
            'DUPONT Jean (C/3 n°42)',
            $this->transform(null, ['template' => '{last_name} {first_name} (C/3 n°{Numéro du C/3})'], input: ['Numéro du C/3' => 42, 'last_name' => 'raw'], output: ['last_name' => 'DUPONT', 'first_name' => 'Jean']),
        );
    }

    public function testCurrentValuePlaceholder(): void
    {
        self::assertSame('Invoice F-1', $this->transform('F-1', ['template' => 'Invoice {@value}']));
    }

    public function testMissingValues(): void
    {
        self::assertSame('DUPONT', $this->transform(null, ['template' => '{last_name} {first_name}'], output: ['last_name' => 'DUPONT']));
        self::assertSame('DUPONT {first_name}', $this->transform(null, ['template' => '{last_name} {first_name}', 'missing' => 'keep'], output: ['last_name' => 'DUPONT']));
        self::assertNull($this->transform(null, ['template' => '{first_name}']));
        self::assertSame('', $this->transform(null, ['template' => '{first_name}', 'empty_to_null' => false]));

        try {
            $this->transform(null, ['template' => '{first_name}', 'missing' => 'error']);
            self::fail('An exception was expected.');
        } catch (EtlException $exception) {
            self::assertSame(EtlErrorCode::MissingTemplateValue, $exception->errorCode());
            self::assertSame('first_name', $exception->errorParameters()['placeholder']);
        }
    }

    public function testFormattingAndEscaping(): void
    {
        self::assertSame(
            '{literal} 15/01/2024 1',
            $this->transform(null, ['template' => '{{literal}}  {date}   {flag}', 'date_format' => 'd/m/Y'], output: ['date' => new \DateTimeImmutable('2024-01-15'), 'flag' => true]),
        );
        self::assertSame(' a  b ', $this->transform(null, ['template' => ' {x}  {y} ', 'trim' => false, 'collapse_whitespace' => false], output: ['x' => 'a', 'y' => 'b']));
    }

    public function testNonScalarPlaceholderValuesAreUnsupported(): void
    {
        $this->expectException(EtlException::class);

        $this->transform(null, ['template' => '{list}'], output: ['list' => ['a']]);
    }

    public function testEmptyTemplatesAreRejected(): void
    {
        $this->expectException(InvalidConfigurationException::class);

        $this->makeTransformer()->optionsSchema()->resolve(['template' => '']);
    }

    protected function makeTransformer(): NamedFieldTransformerInterface
    {
        return new TemplateTransformer();
    }
}
