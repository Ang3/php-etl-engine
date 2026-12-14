<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Transformer\Generic;

use Ang3\Component\ETL\Contract\ContextInterface;
use Ang3\Component\ETL\Contract\Enum\EtlErrorCode;
use Ang3\Component\ETL\Contract\FieldTransformerInterface;
use Ang3\Component\ETL\Exception\UnsupportedFieldValueException;
use Ang3\Component\ETL\Metadata\FieldMetadata;
use Ang3\Component\ETL\Options\OptionDefinition;
use Ang3\Component\ETL\Options\OptionsSchema;
use Ang3\Component\ETL\Options\OptionType;
use Ang3\Component\ETL\Transformer\TransformerTrait;

/**
 * Builds a text value from other values of the row, e.g. "{last_name} {first_name}" or "Order {reference}".
 *
 * A placeholder names any key of the context (an already processed field, else a raw input column) and may contain
 * spaces or accents; "{@value}" is the value received by this step. Use "{{" and "}}" for literal braces.
 * "missing" decides what happens to a placeholder whose value is null or absent: "empty" (empty string), "keep"
 * (placeholder left as is) or "error". Dates are formatted with "date_format".
 */
final class TemplateTransformer implements FieldTransformerInterface
{
    use TransformerTrait;

    public const NAME = 'template';
    public const CURRENT_VALUE_PLACEHOLDER = '@value';

    public function name(): string
    {
        return self::NAME;
    }

    public function optionsSchema(): OptionsSchema
    {
        return new OptionsSchema(
            new OptionDefinition('template', OptionType::String, required: true, validator: static fn (mixed $value): ?string => \is_string($value) && '' !== $value ? null : 'The template cannot be empty.'),
            new OptionDefinition('missing', OptionType::String, default: MissingValue::Empty, enum: MissingValue::class),
            new OptionDefinition('date_format', OptionType::String, default: 'Y-m-d'),
            new OptionDefinition('trim', OptionType::Bool, default: true),
            new OptionDefinition('collapse_whitespace', OptionType::Bool, default: true),
            new OptionDefinition('empty_to_null', OptionType::Bool, default: true),
        );
    }

    public function transform(mixed $value, array $options, FieldMetadata $field, ContextInterface $context): mixed
    {
        $missing = $options['missing'];
        \assert($missing instanceof MissingValue);
        $dateFormat = self::stringOption($options, 'date_format');
        $template = str_replace(['{{', '}}'], ["\u{E000}", "\u{E001}"], self::stringOption($options, 'template'));

        $result = preg_replace_callback('/\{([^{}]+)\}/u', function (array $matches) use ($value, $field, $context, $missing, $dateFormat): string {
            $key = $matches[1];
            $placeholderValue = self::CURRENT_VALUE_PLACEHOLDER === $key ? $value : $context->get($key);

            if (null === $placeholderValue) {
                return match ($missing) {
                    MissingValue::Empty => '',
                    MissingValue::Keep => $matches[0],
                    MissingValue::Error => throw $this->invalid($field, $value, EtlErrorCode::MissingTemplateValue, sprintf('The value "%s" required by the template of field "%s" is missing.', $key, $field->reference), ['placeholder' => $key]),
                };
            }

            if ($placeholderValue instanceof \DateTimeInterface) {
                return $placeholderValue->format($dateFormat);
            }

            try {
                return $this->stringify($placeholderValue, $field);
            } catch (UnsupportedFieldValueException $e) {
                throw new UnsupportedFieldValueException($field, $placeholderValue, sprintf('a scalar value for the placeholder "%s"', $key), previous: $e);
            }
        }, $template);

        \assert(\is_string($result));
        $result = str_replace(["\u{E000}", "\u{E001}"], ['{', '}'], $result);

        if (self::boolOption($options, 'collapse_whitespace')) {
            $result = preg_replace('/\s+/u', ' ', $result) ?? $result;
        }

        if (self::boolOption($options, 'trim')) {
            $result = trim($result);
        }

        return '' === $result && self::boolOption($options, 'empty_to_null') ? null : $result;
    }
}
