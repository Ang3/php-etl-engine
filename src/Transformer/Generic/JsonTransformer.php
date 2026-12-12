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
use Ang3\Component\ETL\Metadata\FieldMetadata;
use Ang3\Component\ETL\Options\OptionDefinition;
use Ang3\Component\ETL\Options\OptionsSchema;
use Ang3\Component\ETL\Options\OptionType;
use Ang3\Component\ETL\Transformer\TransformerTrait;

/**
 * Decodes or encodes JSON, e.g. a column holding a JSON object.
 *
 * - "mode": "decode" (default) or "encode";
 * - "path": when decoding, the value to extract, as keys separated by dots (e.g. "address.city"; null when missing);
 * - "on_invalid": "error" (default), "null" or "pass" (the value is returned unchanged).
 *
 * Arrays are returned unchanged when decoding. Null and empty values are returned as null.
 */
final class JsonTransformer implements FieldTransformerInterface
{
    use TransformerTrait;

    public const NAME = 'json';

    public function name(): string
    {
        return self::NAME;
    }

    public function optionsSchema(): OptionsSchema
    {
        return new OptionsSchema(
            new OptionDefinition('mode', OptionType::String, default: 'decode', allowedValues: ['decode', 'encode']),
            new OptionDefinition('path', OptionType::String, nullable: true),
            new OptionDefinition('on_invalid', OptionType::String, default: 'error', allowedValues: ['error', 'null', 'pass']),
        );
    }

    public function transform(mixed $value, array $options, FieldMetadata $field, ContextInterface $context): mixed
    {
        if (null === $value || '' === $value) {
            return null;
        }

        try {
            if ('encode' === self::stringOption($options, 'mode')) {
                return json_encode($value, \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES | \JSON_PRESERVE_ZERO_FRACTION);
            }

            $decoded = \is_array($value) ? $value : json_decode(trim($this->stringify($value, $field)), true, 512, \JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            return match (self::stringOption($options, 'on_invalid')) {
                'null' => null,
                'pass' => $value,
                default => throw $this->invalid($field, $value, EtlErrorCode::InvalidJson, sprintf('The value of field "%s" is not valid JSON: %s.', $field->reference, $e->getMessage()), ['expected' => 'valid JSON']),
            };
        }

        $path = self::nullableStringOption($options, 'path');

        if (null === $path || '' === $path) {
            return $decoded;
        }

        foreach (explode('.', $path) as $key) {
            if (!\is_array($decoded) || !\array_key_exists($key, $decoded)) {
                return null;
            }

            $decoded = $decoded[$key];
        }

        return $decoded;
    }
}
