<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Transformer\Generic;

use Ang3\Component\ETL\Contract\NamedFieldTransformerInterface;
use Ang3\Component\ETL\Registry\ComponentRegistry;

/**
 * Entry point to the generic named transformers shipped with the library.
 */
final class GenericTransformers
{
    /**
     * @return list<NamedFieldTransformerInterface>
     */
    public static function all(): array
    {
        return [
            new CleanTransformer(),
            new CaseTransformer(),
            new DefaultValueTransformer(),
            new ConstantTransformer(),
            new MapTransformer(),
            new RegexExtractTransformer(),
            new RegexReplaceTransformer(),
            new NumberTransformer(),
            new BooleanTransformer(),
            new DateTransformer(),
            new TemplateTransformer(),
        ];
    }

    /**
     * Creates a transformer registry holding the generic transformers, followed by the given ones.
     *
     * @param iterable<NamedFieldTransformerInterface> $transformers
     *
     * @return ComponentRegistry<NamedFieldTransformerInterface>
     */
    public static function registry(iterable $transformers = []): ComponentRegistry
    {
        /** @var ComponentRegistry<NamedFieldTransformerInterface> $registry */
        $registry = new ComponentRegistry(self::all(), 'transformer');

        foreach ($transformers as $transformer) {
            $registry->add($transformer);
        }

        return $registry;
    }
}
