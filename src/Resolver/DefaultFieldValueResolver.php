<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Resolver;

use Ang3\Component\ETL\Contract\ColumnResolverInterface;
use Ang3\Component\ETL\Contract\ContextInterface;
use Ang3\Component\ETL\Contract\FieldValueResolverInterface;
use Ang3\Component\ETL\Exception\MissingRequiredFieldValueException;
use Ang3\Component\ETL\Metadata\FieldMetadata;
use Ang3\Component\ETL\Metadata\FieldSourceMetadata;

final readonly class DefaultFieldValueResolver implements FieldValueResolverInterface
{
    public function __construct(
        private ColumnResolverInterface $columnResolver,
    ) {
    }

    public function resolve(FieldMetadata $field, ContextInterface $context): mixed
    {
        // Without source, the column named like the field is read
        $source = $field->source ?? new FieldSourceMetadata($field->reference);
        $key = $this->columnResolver->resolve($source, $context);

        if (null !== $key) {
            return $context->getInput($key);
        }

        if ($source->required) {
            throw new MissingRequiredFieldValueException(field: $field, sourceKey: $source->key);
        }

        return $source->default;
    }
}
