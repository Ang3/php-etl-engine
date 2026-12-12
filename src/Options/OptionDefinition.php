<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Options;

use Webmozart\Assert\Assert;

/**
 * Declarative description of one option of a configurable component.
 */
final readonly class OptionDefinition
{
    /**
     * @param list<scalar>                          $allowedValues an empty list allows any value of the declared type
     * @param OptionType|null                       $itemType      type of the items of a List or of the values of a Map
     * @param (\Closure(mixed): (string|null))|null $validator     additional check returning an error message, or null when the value is valid
     * @param array<string, mixed>                  $metadata      free-form hints for consumers (e.g. rendering hints of a user interface)
     */
    public function __construct(
        public string $name,
        public OptionType $type = OptionType::Mixed,
        public bool $required = false,
        public mixed $default = null,
        public bool $nullable = false,
        public array $allowedValues = [],
        public ?OptionType $itemType = null,
        public ?\Closure $validator = null,
        public array $metadata = [],
    ) {
        Assert::stringNotEmpty($name, 'An option name cannot be empty.');
        Assert::allScalar($allowedValues, 'The allowed values of an option must be scalar.');

        if (null !== $itemType) {
            Assert::oneOf($type, [OptionType::List, OptionType::Map], 'An item type can only be declared for a list or a map option.');
        }
    }
}
