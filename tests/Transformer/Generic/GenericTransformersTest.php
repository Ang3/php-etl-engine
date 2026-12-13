<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Tests\Transformer\Generic;

use Ang3\Component\ETL\Tests\Fixtures\CallableFieldTransformer;
use Ang3\Component\ETL\Transformer\Generic\GenericTransformers;
use PHPUnit\Framework\TestCase;

final class GenericTransformersTest extends TestCase
{
    public function testEveryGenericTransformerHasAUniqueName(): void
    {
        $names = array_map(static fn ($transformer): string => $transformer->name(), GenericTransformers::all());

        self::assertSame(['default', 'constant', 'coalesce', 'template'], $names);
    }

    public function testRegistryAcceptsAdditionalTransformers(): void
    {
        $registry = GenericTransformers::registry([new CallableFieldTransformer('custom', static fn (mixed $value): mixed => $value)]);

        self::assertTrue($registry->has('template'));
        self::assertTrue($registry->has('custom'));
    }
}
