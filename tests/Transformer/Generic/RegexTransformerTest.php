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
use Ang3\Component\ETL\Contract\NamedFieldTransformerInterface;
use Ang3\Component\ETL\Exception\EtlException;
use Ang3\Component\ETL\Exception\InvalidConfigurationException;
use Ang3\Component\ETL\Metadata\FieldMetadata;
use Ang3\Component\ETL\Metadata\RowMetadata;
use Ang3\Component\ETL\Transformer\Generic\RegexExtractTransformer;
use Ang3\Component\ETL\Transformer\Generic\RegexReplaceTransformer;
use PHPUnit\Framework\TestCase;

final class RegexTransformerTest extends TestCase
{
    public function testExtraction(): void
    {
        $extract = new RegexExtractTransformer();

        self::assertSame('75001', $this->apply($extract, '75001 PARIS', ['pattern' => '/^\s*(\d{5})/', 'group' => 1]));
        self::assertSame('PARIS', $this->apply($extract, '75001  PARIS ', ['pattern' => '/^\d{5}(?<city>.*)$/', 'group' => 'city']));
        self::assertSame('75001 PARIS', $this->apply($extract, '75001 PARIS', ['pattern' => '/.+/']));
        self::assertNull($this->apply($extract, 'PARIS', ['pattern' => '/^(\d{5})?\s*PARIS/', 'group' => 1]));
        self::assertNull($this->apply($extract, 'PARIS', ['pattern' => '/\d{5}/', 'on_no_match' => 'null']));
        self::assertSame('PARIS', $this->apply($extract, 'PARIS', ['pattern' => '/\d{5}/', 'on_no_match' => 'pass']));
        self::assertNull($this->apply($extract, null, ['pattern' => '/\d{5}/']));
    }

    public function testExtractionFailsWithoutMatchByDefault(): void
    {
        try {
            $this->apply(new RegexExtractTransformer(), 'PARIS', ['pattern' => '/\d{5}/']);
            self::fail('An exception was expected.');
        } catch (EtlException $exception) {
            self::assertSame(EtlErrorCode::PatternMismatch, $exception->errorCode());
            self::assertSame('/\d{5}/', $exception->errorParameters()['pattern']);
        }
    }

    public function testReplacement(): void
    {
        $replace = new RegexReplaceTransformer();

        self::assertSame('0612345678', $this->apply($replace, '06 12 34 56 78', ['pattern' => '/\s+/']));
        self::assertSame('06-12 34', $this->apply($replace, '06 12 34', ['pattern' => '/\s/', 'replacement' => '-', 'limit' => 1]));
        self::assertSame('2024-01-15', $this->apply($replace, '15/01/2024', ['pattern' => '#(\d{2})/(\d{2})/(\d{4})#', 'replacement' => '$3-$2-$1']));
        self::assertNull($this->apply($replace, null, ['pattern' => '/a/']));
    }

    public function testInvalidPatternsAreConfigurationErrors(): void
    {
        foreach ([new RegexExtractTransformer(), new RegexReplaceTransformer()] as $transformer) {
            try {
                $transformer->optionsSchema()->resolve(['pattern' => '/(unclosed/']);
                self::fail('An exception was expected.');
            } catch (InvalidConfigurationException $exception) {
                self::assertSame('pattern', $exception->violations()[0]->path);
            }
        }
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
