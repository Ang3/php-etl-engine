<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Definition;

use Ang3\Component\ETL\Contract\DatasetInterface;
use Ang3\Component\ETL\Metadata\FieldMetadata;

/**
 * What a pipeline is configured to do with each row, independently of the rows themselves.
 *
 * It can be validated without any data, e.g. when a configuration is saved.
 */
final readonly class Definition
{
    /**
     * @param list<FieldMetadata> $fields
     */
    public function __construct(
        public array $fields,
    ) {
    }

    public static function fromDataset(DatasetInterface $dataset): self
    {
        return new self(array_values($dataset->getFields()));
    }
}
