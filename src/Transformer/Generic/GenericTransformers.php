<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Transformer\Generic;

use Ang3\Component\ETL\Contract\FieldTransformerInterface;
use Ang3\Component\ETL\Registry\ComponentRegistry;

/**
 * Entry point to the generic named transformers shipped with the library: the transformers relying on the row (default
 * values, constants, first filled value, templates). The normalization of the values (text, numbers, dates...) is
 * provided by the normalizers, through ang3/php-etl-normalizer-transformer.
 */
final class GenericTransformers
{
    /**
     * @return list<FieldTransformerInterface>
     */
    public static function all(): array
    {
        return [
            new DefaultValueTransformer(),
            new ConstantTransformer(),
            new CoalesceTransformer(),
            new TemplateTransformer(),
        ];
    }

    /**
     * Creates a transformer registry holding the generic transformers, followed by the given ones.
     *
     * @param iterable<FieldTransformerInterface> $transformers
     *
     * @return ComponentRegistry<FieldTransformerInterface>
     */
    public static function registry(iterable $transformers = []): ComponentRegistry
    {
        /** @var ComponentRegistry<FieldTransformerInterface> $registry */
        $registry = new ComponentRegistry(self::all(), 'transformer');

        foreach ($transformers as $transformer) {
            $registry->add($transformer);
        }

        return $registry;
    }
}
