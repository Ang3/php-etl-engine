<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Registry;

use Ang3\Component\ETL\Contract\ConfigurableComponentInterface;
use Ang3\Component\ETL\Exception\UnknownComponentException;

/**
 * Holds configurable components of one kind (transformers, row filters, row validators...) indexed by name.
 *
 * @template T of ConfigurableComponentInterface
 */
final class ComponentRegistry
{
    /**
     * @var array<string, T>
     */
    private array $components = [];

    /**
     * @param iterable<T> $components
     * @param string      $componentType human-readable kind of the components, used in error messages
     */
    public function __construct(iterable $components = [], private readonly string $componentType = 'component')
    {
        foreach ($components as $component) {
            $this->add($component);
        }
    }

    /**
     * @param T $component
     *
     * @throws \InvalidArgumentException when another component already has the same name
     */
    public function add(ConfigurableComponentInterface $component): void
    {
        $name = $component->name();

        if (\array_key_exists($name, $this->components)) {
            throw new \InvalidArgumentException(sprintf('A %s named "%s" is already registered.', $this->componentType, $name));
        }

        $this->components[$name] = $component;
    }

    public function has(string $name): bool
    {
        return \array_key_exists($name, $this->components);
    }

    /**
     * @return T
     *
     * @throws UnknownComponentException
     */
    public function get(string $name): ConfigurableComponentInterface
    {
        return $this->components[$name] ?? throw new UnknownComponentException($name, $this->componentType);
    }

    /**
     * @return array<string, T>
     */
    public function all(): array
    {
        return $this->components;
    }

    public function componentType(): string
    {
        return $this->componentType;
    }
}
