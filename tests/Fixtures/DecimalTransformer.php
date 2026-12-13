<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Tests\Fixtures;

use Ang3\Component\ETL\Contract\ContextInterface;
use Ang3\Component\ETL\Contract\Enum\EtlErrorCode;
use Ang3\Component\ETL\Contract\FieldTransformerInterface;
use Ang3\Component\ETL\Metadata\FieldMetadata;
use Ang3\Component\ETL\Options\OptionDefinition;
use Ang3\Component\ETL\Options\OptionsSchema;
use Ang3\Component\ETL\Options\OptionType;
use Ang3\Component\ETL\Transformer\TransformerTrait;

/**
 * A configurable transformer for the tests: parses a decimal number ("1 234,50 €" with "," as decimal separator), as an
 * integer in minor units when "minor_units" is set.
 */
final class DecimalTransformer implements FieldTransformerInterface
{
    use TransformerTrait;

    public function name(): string
    {
        return 'decimal';
    }

    public function optionsSchema(): OptionsSchema
    {
        return new OptionsSchema(
            new OptionDefinition('decimal_separator', OptionType::String, default: '.', allowedValues: ['.', ',']),
            new OptionDefinition('minor_units', OptionType::Int, nullable: true),
        );
    }

    public function transform(mixed $value, array $options, FieldMetadata $field, ContextInterface $context): mixed
    {
        if (null === $value) {
            return null;
        }

        $string = (string) preg_replace('/[^\d\-'.preg_quote(self::stringOption($options, 'decimal_separator'), '/').']/u', '', $this->stringify($value, $field));
        $string = str_replace(',', '.', $string);

        if (!is_numeric($string)) {
            throw $this->invalid($field, $value, EtlErrorCode::InvalidNumber, sprintf('The value of field "%s" is not a number.', $field->reference));
        }

        $minorUnits = self::nullableIntOption($options, 'minor_units');

        return null === $minorUnits ? (float) $string : (int) round((float) $string * 10 ** $minorUnits);
    }
}
