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
     * Accepted values; an empty list allows any value of the declared type. Given by the cases of $enum when it is set.
     *
     * @var list<scalar>
     */
    public array $allowedValues;

    /**
     * Type of the items of a List or of the values of a Map.
     */
    public ?OptionType $itemType;

    /**
     * @param list<scalar>                          $allowedValues an empty list allows any value of the declared type
     * @param OptionType|null                       $itemType      type of the items of a List or of the values of a Map
     * @param (\Closure(mixed): (string|null))|null $validator     additional check returning an error message, or null when the value is valid
     * @param array<string, mixed>                  $metadata      free-form hints for consumers (e.g. rendering hints of a user interface)
     * @param class-string<\BackedEnum>|null        $enum          backed enum of the value (String or Int option) or of the items (List option): the
     *                                                             backed values are accepted, as well as the cases, and resolved as cases
     */
    public function __construct(
        public string $name,
        public OptionType $type = OptionType::Mixed,
        public bool $required = false,
        public mixed $default = null,
        public bool $nullable = false,
        array $allowedValues = [],
        ?OptionType $itemType = null,
        public ?\Closure $validator = null,
        public array $metadata = [],
        public ?string $enum = null,
    ) {
        Assert::stringNotEmpty($name, 'An option name cannot be empty.');
        Assert::allScalar($allowedValues, 'The allowed values of an option must be scalar.');

        if (null !== $enum) {
            Assert::true(is_subclass_of($enum, \BackedEnum::class), sprintf('The enum of the option "%s" must be a backed enum.', $name));
            $backing = 'int' === (string) (new \ReflectionEnum($enum))->getBackingType() ? OptionType::Int : OptionType::String;
            Assert::true(\in_array($type, [$backing, OptionType::List], true), sprintf('The option "%s" of an enum must be of type "%s", or a list.', $name, $backing->value));
            Assert::true([] === $allowedValues, sprintf('The allowed values of the option "%s" are given by its enum.', $name));

            $values = array_map(static fn (\BackedEnum $case): int|string => $case->value, $enum::cases());
            [$allowedValues, $itemType] = OptionType::List === $type ? [[], $backing] : [$values, $itemType];
        }

        if (null !== $itemType) {
            Assert::oneOf($type, [OptionType::List, OptionType::Map], 'An item type can only be declared for a list or a map option.');
        }

        $this->allowedValues = $allowedValues;
        $this->itemType = $itemType;
    }
}
