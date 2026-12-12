<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Tests\Configuration;

use Ang3\Component\ETL\Configuration\ConfigurationViolation;
use Ang3\Component\ETL\Configuration\ConfigurationViolationCode;
use Ang3\Component\ETL\Configuration\DefaultConfigurationValidator;
use Ang3\Component\ETL\Definition\Definition;
use Ang3\Component\ETL\Metadata\ComponentMetadata;
use Ang3\Component\ETL\Metadata\FieldMetadata;
use Ang3\Component\ETL\Options\OptionDefinition;
use Ang3\Component\ETL\Options\OptionsSchema;
use Ang3\Component\ETL\Options\OptionType;
use Ang3\Component\ETL\Registry\ComponentRegistry;
use Ang3\Component\ETL\Tests\Fixtures\CallableNamedFieldTransformer;
use PHPUnit\Framework\TestCase;

final class DefaultConfigurationValidatorTest extends TestCase
{
    public function testValidDefinitionHasNoViolation(): void
    {
        $definition = new Definition([
            new FieldMetadata('reference', 'string', steps: [new ComponentMetadata('number', ['decimal_separator' => ','])]),
            new FieldMetadata('amount', 'string'),
        ]);

        self::assertSame([], $this->makeValidator()->validate($definition));
    }

    public function testEveryViolationIsReportedWithItsFullPath(): void
    {
        $definition = new Definition([
            new FieldMetadata('reference', 'string'),
            new FieldMetadata(' ', 'string'),
            new FieldMetadata('reference', 'string', steps: [
                new ComponentMetadata('number'),
                new ComponentMetadata('missing'),
                new ComponentMetadata('number', ['decimal_separator' => 1, 'other' => true]),
            ]),
        ]);

        self::assertSame(
            [
                ['fields[1].reference', ConfigurationViolationCode::InvalidStructure],
                ['fields[2].reference', ConfigurationViolationCode::DuplicateReference],
                ['fields[2].steps[1].name', ConfigurationViolationCode::UnknownComponent],
                ['fields[2].steps[2].options.other', ConfigurationViolationCode::UnknownOption],
                ['fields[2].steps[2].options.decimal_separator', ConfigurationViolationCode::InvalidOptionType],
            ],
            array_map(
                static fn (ConfigurationViolation $violation): array => [$violation->path, $violation->code],
                $this->makeValidator()->validate($definition),
            ),
        );
    }

    public function testStepsAreUnknownWithoutRegisteredTransformers(): void
    {
        $definition = new Definition([new FieldMetadata('a', 'string', steps: [new ComponentMetadata('number')])]);

        $violations = (new DefaultConfigurationValidator())->validate($definition);

        self::assertCount(1, $violations);
        self::assertSame('Unknown transformer "number".', $violations[0]->message);
    }

    private function makeValidator(): DefaultConfigurationValidator
    {
        return new DefaultConfigurationValidator(new ComponentRegistry([
            new CallableNamedFieldTransformer(
                name: 'number',
                transform: static fn (mixed $value): mixed => $value,
                optionsSchema: new OptionsSchema(new OptionDefinition('decimal_separator', OptionType::String, default: '.')),
            ),
        ], 'transformer'));
    }
}
