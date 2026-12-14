<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Transformer\Generic;

use Ang3\Component\ETL\Contract\ContextInterface;
use Ang3\Component\ETL\Contract\FieldTransformerInterface;
use Ang3\Component\ETL\Metadata\FieldMetadata;
use Ang3\Component\ETL\Options\OptionDefinition;
use Ang3\Component\ETL\Options\OptionsSchema;
use Ang3\Component\ETL\Options\OptionType;
use Ang3\Component\ETL\Text\StringHelper;
use Ang3\Component\ETL\Transformer\TransformerTrait;

/**
 * Replaces a missing value by a default one.
 *
 * "when": "null" (null only), "empty" (null, empty string or empty array) or "blank" (empty, or a whitespace-only string).
 */
final class DefaultValueTransformer implements FieldTransformerInterface
{
    use TransformerTrait;

    public const NAME = 'default';

    public function name(): string
    {
        return self::NAME;
    }

    public function optionsSchema(): OptionsSchema
    {
        return new OptionsSchema(
            new OptionDefinition('value', required: true),
            new OptionDefinition('when', OptionType::String, default: DefaultWhen::Empty, enum: DefaultWhen::class),
        );
    }

    public function transform(mixed $value, array $options, FieldMetadata $field, ContextInterface $context): mixed
    {
        $when = $options['when'];
        \assert($when instanceof DefaultWhen);

        $missing = match ($when) {
            DefaultWhen::Null => null === $value,
            DefaultWhen::Empty => null === $value || '' === $value || [] === $value,
            DefaultWhen::Blank => null === $value || [] === $value || (\is_string($value) && '' === trim(StringHelper::normalizeSpaces($value))),
        };

        return $missing ? $options['value'] : $value;
    }
}
