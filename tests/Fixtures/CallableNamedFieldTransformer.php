<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Tests\Fixtures;

use Ang3\Component\ETL\Contract\ContextInterface;
use Ang3\Component\ETL\Contract\NamedFieldTransformerInterface;
use Ang3\Component\ETL\Metadata\FieldMetadata;
use Ang3\Component\ETL\Options\OptionsSchema;

final class CallableNamedFieldTransformer implements NamedFieldTransformerInterface
{
    /**
     * @param \Closure(mixed, array<string, mixed>, FieldMetadata, ContextInterface): mixed $transform
     */
    public function __construct(
        private readonly string $name,
        private readonly \Closure $transform,
        private readonly OptionsSchema $optionsSchema = new OptionsSchema(),
    ) {
    }

    public function name(): string
    {
        return $this->name;
    }

    public function optionsSchema(): OptionsSchema
    {
        return $this->optionsSchema;
    }

    public function transform(mixed $value, array $options, FieldMetadata $field, ContextInterface $context): mixed
    {
        return ($this->transform)($value, $options, $field, $context);
    }
}
