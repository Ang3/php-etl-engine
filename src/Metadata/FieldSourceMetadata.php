<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Metadata;

/**
 * Where the raw value of a field is read: an input column, found by its key or one of its aliases.
 */
final readonly class FieldSourceMetadata
{
    /**
     * @param string|null  $key      input column
     * @param list<string> $aliases  other accepted column names, tried in order after the key
     * @param mixed        $default  value used when no column is found
     * @param bool         $required whether a missing column is an error
     */
    public function __construct(
        public ?string $key = null,
        public array $aliases = [],
        public mixed $default = null,
        public bool $required = false,
    ) {
    }

    /**
     * The column names to look for, in order: the key, then the aliases.
     *
     * @return list<string>
     */
    public function candidates(): array
    {
        return array_values(array_filter(
            [$this->key, ...$this->aliases],
            static fn (?string $candidate): bool => null !== $candidate && '' !== $candidate,
        ));
    }
}
