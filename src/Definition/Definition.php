<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Definition;

use Ang3\Component\ETL\Contract\Enum\FilterPhase;
use Ang3\Component\ETL\Metadata\ComponentMetadata;
use Ang3\Component\ETL\Metadata\FieldMetadata;
use Ang3\Component\ETL\Metadata\RowFilterMetadata;

/**
 * What a pipeline does with each row, independently of the rows themselves: the fields, the row filters and the row
 * validators.
 *
 * It can be validated without any data, e.g. when a configuration is saved.
 */
final readonly class Definition
{
    /**
     * @param list<FieldMetadata>     $fields     processed in order
     * @param list<RowFilterMetadata> $filters    run in order, by phase
     * @param list<ComponentMetadata> $validators run in order, once every field is valid
     */
    public function __construct(
        public array $fields,
        public array $filters = [],
        public array $validators = [],
    ) {
    }

    /**
     * @return list<RowFilterMetadata>
     */
    public function filtersOf(FilterPhase $phase): array
    {
        return array_values(array_filter($this->filters, static fn (RowFilterMetadata $filter): bool => $filter->phase === $phase));
    }
}
