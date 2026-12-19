<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Metadata;

/**
 * Declarative description of one field: where its value comes from, how it is transformed and where it goes.
 */
final readonly class FieldMetadata
{
    /**
     * @param FieldSourceMetadata|null $source    input column(s) to read; when null, the input column named like the reference is read
     * @param FieldTargetMetadata|null $target    output destination; a field without target is virtual (an intermediate value)
     * @param list<ComponentMetadata>  $steps     ordered named transformations applied to the resolved value
     * @param array<string, mixed>     $metadata  free-form information for consumers (label, help, rendering hints...)
     * @param InvalidFieldPolicy       $onInvalid what happens to the row when the value of the field is invalid
     */
    public function __construct(
        public string $reference,
        public ?FieldSourceMetadata $source = null,
        public ?FieldTargetMetadata $target = null,
        public array $steps = [],
        public array $metadata = [],
        public InvalidFieldPolicy $onInvalid = InvalidFieldPolicy::Error,
    ) {
    }

    public function isVirtual(): bool
    {
        return null === $this->target;
    }

    public function hasTarget(): bool
    {
        return null !== $this->target;
    }

    public function hasSteps(): bool
    {
        return [] !== $this->steps;
    }

    public function getMetadata(string $key, mixed $default = null): mixed
    {
        return \array_key_exists($key, $this->metadata) ? $this->metadata[$key] : $default;
    }
}
