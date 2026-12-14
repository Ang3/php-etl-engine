<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Tests\Options;

use Ang3\Component\ETL\Configuration\ConfigurationViolation;
use Ang3\Component\ETL\Configuration\ConfigurationViolationCode;
use Ang3\Component\ETL\Exception\InvalidConfigurationException;
use Ang3\Component\ETL\Options\OptionDefinition;
use Ang3\Component\ETL\Options\OptionsSchema;
use Ang3\Component\ETL\Options\OptionType;
use Ang3\Component\ETL\Rule\ConditionOperator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class OptionsSchemaTest extends TestCase
{
    public function testEmptySchemaResolvesNoOption(): void
    {
        self::assertSame([], OptionsSchema::empty()->resolve([]));
    }

    public function testDefaultsAreAppliedToMissingOptionalOptions(): void
    {
        $schema = new OptionsSchema(
            new OptionDefinition('separator', OptionType::String, default: ','),
            new OptionDefinition('strict', OptionType::Bool, default: false),
        );

        self::assertSame(['separator' => ',', 'strict' => false], $schema->resolve([]));
        self::assertSame(['separator' => ';', 'strict' => false], $schema->resolve(['separator' => ';']));
    }

    public function testIntegersAreResolvedAsFloatsForFloatOptions(): void
    {
        $schema = new OptionsSchema(new OptionDefinition('ratio', OptionType::Float));

        self::assertSame(['ratio' => 2.0], $schema->resolve(['ratio' => 2]));
    }

    public function testNullIsAcceptedOnlyForNullableOrMixedOptions(): void
    {
        $schema = new OptionsSchema(
            new OptionDefinition('nullable', OptionType::String, nullable: true),
            new OptionDefinition('mixed'),
        );

        self::assertSame(['nullable' => null, 'mixed' => null], $schema->resolve(['nullable' => null, 'mixed' => null]));

        $violations = $this->resolveViolations(new OptionsSchema(new OptionDefinition('name', OptionType::String)), ['name' => null]);
        self::assertSame(ConfigurationViolationCode::InvalidOptionType, $violations[0]->code);
    }

    /**
     * @return iterable<string, array{OptionType, mixed, bool}>
     */
    public static function provideTypeChecks(): iterable
    {
        yield 'string ok' => [OptionType::String, 'a', true];
        yield 'string ko' => [OptionType::String, 1, false];
        yield 'int ok' => [OptionType::Int, 1, true];
        yield 'int ko' => [OptionType::Int, 1.5, false];
        yield 'float ok' => [OptionType::Float, 1.5, true];
        yield 'float ko' => [OptionType::Float, '1.5', false];
        yield 'number accepts float' => [OptionType::Number, 1.5, true];
        yield 'number ko' => [OptionType::Number, '1', false];
        yield 'bool ok' => [OptionType::Bool, true, true];
        yield 'bool ko' => [OptionType::Bool, 1, false];
        yield 'list ok' => [OptionType::List, ['a', 'b'], true];
        yield 'list ko' => [OptionType::List, ['a' => 'b'], false];
        yield 'map ok' => [OptionType::Map, ['a' => 'b'], true];
        yield 'map accepts numeric keys' => [OptionType::Map, [0 => 'a', 1 => 'b'], true];
        yield 'map ko' => [OptionType::Map, 'a', false];
        yield 'mixed accepts anything' => [OptionType::Mixed, new \stdClass(), true];
    }

    #[DataProvider('provideTypeChecks')]
    public function testTypesAreChecked(OptionType $type, mixed $value, bool $valid): void
    {
        $schema = new OptionsSchema(new OptionDefinition('option', $type));

        if ($valid) {
            self::assertSame(['option' => $value], $schema->resolve(['option' => $value]));

            return;
        }

        $violations = $this->resolveViolations($schema, ['option' => $value]);
        self::assertCount(1, $violations);
        self::assertSame('option', $violations[0]->path);
        self::assertSame(ConfigurationViolationCode::InvalidOptionType, $violations[0]->code);
        self::assertSame($type->value, $violations[0]->parameters['expected']);
    }

    public function testEveryViolationIsCollectedWithItsPath(): void
    {
        $schema = new OptionsSchema(
            new OptionDefinition('formats', OptionType::List, required: true, itemType: OptionType::String),
            new OptionDefinition('timezone', OptionType::String, required: true),
            new OptionDefinition('labels', OptionType::Map, itemType: OptionType::String),
        );

        $violations = $this->resolveViolations($schema, [
            'formats' => ['d/m/Y', 12],
            'labels' => ['yes' => 'Y', 'no' => false],
            'unknown' => true,
        ]);

        self::assertSame(
            [
                ['unknown', ConfigurationViolationCode::UnknownOption],
                ['formats[1]', ConfigurationViolationCode::InvalidOptionType],
                ['timezone', ConfigurationViolationCode::MissingOption],
                ['labels.no', ConfigurationViolationCode::InvalidOptionType],
            ],
            array_map(static fn (ConfigurationViolation $violation): array => [$violation->path, $violation->code], $violations),
        );
    }

    public function testAllowedValuesAreChecked(): void
    {
        $schema = new OptionsSchema(new OptionDefinition('mode', OptionType::String, allowedValues: ['upper', 'lower']));

        self::assertSame(['mode' => 'upper'], $schema->resolve(['mode' => 'upper']));

        $violations = $this->resolveViolations($schema, ['mode' => 'title']);
        self::assertSame(ConfigurationViolationCode::InvalidOptionValue, $violations[0]->code);
        self::assertSame('The option "mode" must be one of "\'upper\'", "\'lower\'".', $violations[0]->message);
    }

    public function testCustomValidatorRunsOnlyOnWellTypedValues(): void
    {
        $calls = 0;
        $schema = new OptionsSchema(new OptionDefinition(
            name: 'pattern',
            type: OptionType::String,
            validator: static function (mixed $value) use (&$calls): ?string {
                ++$calls;

                return '' === $value ? 'The pattern cannot be empty.' : null;
            },
        ));

        self::assertSame(['pattern' => '/a/'], $schema->resolve(['pattern' => '/a/']));

        $violations = $this->resolveViolations($schema, ['pattern' => '']);
        self::assertSame('The pattern cannot be empty.', $violations[0]->message);

        $this->resolveViolations($schema, ['pattern' => 1]);
        self::assertSame(2, $calls);
    }

    public function testDefinitionsAreExposed(): void
    {
        $definition = new OptionDefinition('separator', OptionType::String, metadata: ['widget' => 'text']);
        $schema = new OptionsSchema($definition);

        self::assertSame([$definition], $schema->definitions());
        self::assertTrue($schema->has('separator'));
        self::assertFalse($schema->has('other'));
        self::assertSame($definition, $schema->get('separator'));
        self::assertSame(['widget' => 'text'], $schema->get('separator')->metadata);
    }

    public function testGettingAnUndeclaredOptionFails(): void
    {
        $this->expectException(\OutOfBoundsException::class);

        OptionsSchema::empty()->get('missing');
    }

    public function testDuplicateDefinitionsAreRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('The option "a" is declared twice.');

        new OptionsSchema(new OptionDefinition('a'), new OptionDefinition('a'));
    }

    public function testItemTypeIsRejectedForScalarOptions(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new OptionDefinition('a', OptionType::String, itemType: OptionType::String);
    }

    /**
     * @param array<string, mixed> $options
     *
     * @return list<ConfigurationViolation>
     */
    private function resolveViolations(OptionsSchema $schema, array $options): array
    {
        try {
            $schema->resolve($options);
        } catch (InvalidConfigurationException $exception) {
            return $exception->violations();
        }

        self::fail('The options were expected to be invalid.');
    }

    public function testEnumOptionsResolveToTheirCases(): void
    {
        $schema = new OptionsSchema(
            new OptionDefinition('operator', OptionType::String, default: ConditionOperator::Equals, enum: ConditionOperator::class),
            new OptionDefinition('operators', OptionType::List, default: [], enum: ConditionOperator::class),
        );

        self::assertSame(['equals', 'not_equals', 'in', 'not_in', 'empty', 'not_empty', 'matches'], $schema->get('operator')->allowedValues);
        self::assertSame(OptionType::String, $schema->get('operators')->itemType);
        self::assertSame(['operator' => ConditionOperator::Equals, 'operators' => []], $schema->resolve([]));
        // The backed values of a configuration, and the cases of a PHP code
        self::assertSame(
            ['operator' => ConditionOperator::In, 'operators' => [ConditionOperator::Empty, ConditionOperator::Matches]],
            $schema->resolve(['operator' => 'in', 'operators' => ['empty', ConditionOperator::Matches]]),
        );

        try {
            $schema->resolve(['operator' => 'like', 'operators' => ['empty', 'like']]);
            self::fail('The options were expected to be invalid.');
        } catch (InvalidConfigurationException $exception) {
            self::assertSame(['operator', 'operators[1]'], array_map(static fn (ConfigurationViolation $violation): string => $violation->path, $exception->violations()));
        }
    }

    public function testEnumOptionsNeedAMatchingType(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new OptionDefinition('operator', OptionType::Int, enum: ConditionOperator::class);
    }
}
