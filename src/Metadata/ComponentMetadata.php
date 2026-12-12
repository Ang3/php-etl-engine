<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Metadata;

/**
 * Declarative reference to a configurable component: its name and its raw (unresolved) options.
 */
final readonly class ComponentMetadata
{
    /**
     * @param array<string, mixed> $options
     */
    public function __construct(
        public string $name,
        public array $options = [],
    ) {
    }
}
