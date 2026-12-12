<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Contract;

use Ang3\Component\ETL\Exception\ValidationEtlException;
use Ang3\Component\ETL\Metadata\FieldMetadata;

/**
 * Transforms the value of a field. Fields reference transformers by name in their steps (FieldMetadata::$steps).
 *
 * Implementations should be stateless: the same instance transforms every row, with the options of each step.
 */
interface FieldTransformerInterface extends ConfigurableComponentInterface
{
    /**
     * @param array<string, mixed> $options options of the step, already resolved against self::optionsSchema()
     *
     * @throws ValidationEtlException when the value cannot be transformed because of the data
     */
    public function transform(mixed $value, array $options, FieldMetadata $field, ContextInterface $context): mixed;
}
