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
 * A transformer addressed by name from the steps of a field (FieldMetadata::$steps), with its own options.
 */
interface NamedFieldTransformerInterface extends ConfigurableComponentInterface
{
    /**
     * @param array<string, mixed> $options options already resolved against self::optionsSchema()
     *
     * @throws ValidationEtlException when the value cannot be transformed because of the data
     */
    public function transform(mixed $value, array $options, FieldMetadata $field, ContextInterface $context): mixed;
}
