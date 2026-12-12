<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Tests\Rule;

use Ang3\Component\ETL\Context\DefaultContext;
use Ang3\Component\ETL\Contract\DatasetInterface;
use Ang3\Component\ETL\Exception\InvalidConfigurationException;
use Ang3\Component\ETL\Metadata\RowMetadata;
use Ang3\Component\ETL\Options\OptionsSchema;
use Ang3\Component\ETL\Rule\Condition;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ConditionTest extends TestCase
{
    /**
     * @return iterable<string, array{array<string, mixed>, bool}>
     */
    public static function provideConditions(): iterable
    {
        yield 'equals, trimmed and case-insensitive' => [['operator' => 'equals', 'value' => 'total'], true];
        yield 'equals, case-sensitive' => [['operator' => 'equals', 'value' => 'total', 'case_sensitive' => true], false];
        yield 'not equals' => [['operator' => 'not_equals', 'value' => 'other'], true];
        yield 'in' => [['operator' => 'in', 'values' => ['sum', 'TOTAL']], true];
        yield 'not in' => [['operator' => 'not_in', 'values' => ['sum']], true];
        yield 'empty' => [['field' => 'blank', 'operator' => 'empty'], true];
        yield 'missing is empty' => [['field' => 'unknown', 'operator' => 'empty'], true];
        yield 'not empty' => [['operator' => 'not_empty'], true];
        yield 'matches' => [['operator' => 'matches', 'pattern' => '/^tot/i'], true];
        yield 'number equals' => [['field' => 'zero', 'operator' => 'equals', 'value' => 0], true];
        yield 'processed value first' => [['field' => 'label', 'operator' => 'equals', 'value' => 'processed'], true];
        yield 'missing never equals' => [['field' => 'unknown', 'operator' => 'equals', 'value' => ''], false];
    }

    /**
     * @param array<string, mixed> $options
     */
    #[DataProvider('provideConditions')]
    public function testConditions(array $options, bool $expected): void
    {
        $context = new DefaultContext(
            $this->createStub(DatasetInterface::class),
            new RowMetadata(['Label' => ' Total ', 'blank' => "\u{00A0}", 'zero' => 0, 'label' => 'raw']),
            new RowMetadata(['label' => 'processed']),
        );
        $resolved = (new OptionsSchema(...Condition::optionDefinitions()))->resolve($options + ['field' => 'Label']);

        self::assertSame($expected, Condition::matches($resolved, $context));
    }

    public function testPrefixedOptions(): void
    {
        $schema = new OptionsSchema(...Condition::optionDefinitions('when_'));

        self::assertTrue($schema->has('when_field'));
        self::assertTrue($schema->has('when_operator'));
    }

    public function testInvalidPatternIsAConfigurationError(): void
    {
        $this->expectException(InvalidConfigurationException::class);

        (new OptionsSchema(...Condition::optionDefinitions()))->resolve(['field' => 'a', 'operator' => 'matches', 'pattern' => '/(']);
    }
}
