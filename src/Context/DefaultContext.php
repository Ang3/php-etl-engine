<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Context;

use Ang3\Component\ETL\Contract\ColumnResolverInterface;
use Ang3\Component\ETL\Contract\ContextInterface;
use Ang3\Component\ETL\Contract\DatasetInterface;
use Ang3\Component\ETL\Contract\MutableRowInterface;
use Ang3\Component\ETL\Contract\PositionedRowInterface;
use Ang3\Component\ETL\Contract\RowInterface;
use Ang3\Component\ETL\Exception\MissingContextValueException;
use Ang3\Component\ETL\Metadata\FieldSourceMetadata;

class DefaultContext implements ContextInterface
{
    /**
     * @var array<string, mixed>
     */
    private array $cache = [];

    /**
     * @param array<string, mixed>         $options        options of the run
     * @param ColumnResolverInterface|null $columnResolver tolerant lookup of the input columns, used by get() and has()
     */
    public function __construct(
        private readonly DatasetInterface $dataset,
        private readonly RowInterface $input,
        private readonly MutableRowInterface $output,
        private readonly array $options = [],
        private readonly ?ColumnResolverInterface $columnResolver = null,
    ) {
    }

    public function dataset(): DatasetInterface
    {
        return $this->dataset;
    }

    public function input(): RowInterface
    {
        return $this->input;
    }

    public function output(): MutableRowInterface
    {
        return $this->output;
    }

    public function rowIndex(): ?int
    {
        return $this->input instanceof PositionedRowInterface
            ? $this->input->rowIndex()
            : null;
    }

    public function sourceLineNumber(): ?int
    {
        return $this->input instanceof PositionedRowInterface
            ? $this->input->sourceLineNumber()
            : null;
    }

    public function getInput(string $key, mixed $default = null): mixed
    {
        return $this->input->has($key) ? $this->input->get($key) : $default;
    }

    public function hasInput(string $key): bool
    {
        return $this->input->has($key);
    }

    public function getOutput(string $key, mixed $default = null): mixed
    {
        return $this->output->has($key) ? $this->output->get($key) : $default;
    }

    public function hasOutput(string $key): bool
    {
        return $this->output->has($key);
    }

    /**
     * Smart getter.
     *
     * Resolution order:
     * 1. cache
     * 2. output / transformed values
     * 3. input / raw values
     */
    public function get(string $key, mixed $default = null): mixed
    {
        if ($this->hasCached($key)) {
            return $this->recall($key);
        }

        if ($this->hasOutput($key)) {
            return $this->getOutput($key);
        }

        if ($this->hasInput($key)) {
            return $this->getInput($key);
        }

        $column = $this->resolveColumn($key);

        return null === $column ? $default : $this->getInput($column);
    }

    public function has(string $key): bool
    {
        return $this->hasCached($key)
            || $this->hasOutput($key)
            || $this->hasInput($key)
            || null !== $this->resolveColumn($key);
    }

    /**
     * The input column matching a name with the tolerant lookup rules (case, spacing, accents...), if any.
     */
    private function resolveColumn(string $key): ?string
    {
        return $this->columnResolver?->resolve(new FieldSourceMetadata($key), $this);
    }

    public function set(string $key, mixed $value): void
    {
        $this->output->set($key, $value);
    }

    public function remember(string $key, mixed $value): void
    {
        $this->cache[$key] = $value;
    }

    public function recall(string $key, mixed $default = null): mixed
    {
        return array_key_exists($key, $this->cache)
            ? $this->cache[$key]
            : $default;
    }

    public function hasCached(string $key): bool
    {
        return array_key_exists($key, $this->cache);
    }

    public function getOption(string $key, mixed $default = null): mixed
    {
        return array_key_exists($key, $this->options)
            ? $this->options[$key]
            : $default;
    }

    public function hasOption(string $key): bool
    {
        return array_key_exists($key, $this->options);
    }

    public function options(): array
    {
        return $this->options;
    }

    public function getRequired(string $key): mixed
    {
        if (!$this->has($key)) {
            throw new MissingContextValueException($key);
        }

        return $this->get($key);
    }
}
