<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Metadata;

use Ang3\Component\ETL\Contract\Enum\FilterPhase;

/**
 * Declarative reference to a row filter: the filter (name and options) and when it runs.
 */
final readonly class RowFilterMetadata
{
    public function __construct(
        public ComponentMetadata $component,
        public FilterPhase $phase = FilterPhase::BeforeFields,
    ) {
    }

    /**
     * @param array<string, mixed> $options
     */
    public static function create(string $name, array $options = [], FilterPhase $phase = FilterPhase::BeforeFields): self
    {
        return new self(new ComponentMetadata($name, $options), $phase);
    }
}
