<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Contract;

use Ang3\Component\ETL\Exception\MissingContextValueException;

/**
 * State of the row being processed, shared by every component involved in its processing.
 *
 * It gives access to the dataset, the raw input row, the output row being built, the position of the row, a per-row
 * cache and the options of the run. A new context is created for each row.
 */
interface ContextInterface
{
    public function dataset(): DatasetInterface;

    public function input(): RowInterface;

    public function output(): MutableRowInterface;

    /**
     * Position of the row in the dataset, when the input row is a PositionedRowInterface.
     */
    public function rowIndex(): ?int;

    /**
     * Line number of the row in its source (e.g. the line of a CSV file), when known.
     */
    public function sourceLineNumber(): ?int;

    public function getInput(string $key, mixed $default = null): mixed;

    public function hasInput(string $key): bool;

    public function getOutput(string $key, mixed $default = null): mixed;

    public function hasOutput(string $key): bool;

    /**
     * Smart getter: the per-row cache first, then the output (already processed fields), then the raw input — by its
     * exact name, else with the tolerant lookup of the columns (case, spacing, accents...), like the field sources.
     */
    public function get(string $key, mixed $default = null): mixed;

    public function has(string $key): bool;

    /**
     * @throws MissingContextValueException when the key is found nowhere
     */
    public function getRequired(string $key): mixed;

    /**
     * Writes a value on the output row.
     */
    public function set(string $key, mixed $value): void;

    /**
     * Stores a value for the rest of the processing of the row only (e.g. an intermediate lookup result).
     */
    public function remember(string $key, mixed $value): void;

    public function recall(string $key, mixed $default = null): mixed;

    public function hasCached(string $key): bool;

    /**
     * Option of the run, given to Engine::process() (e.g. a reference date or a locale), identical for every row.
     */
    public function getOption(string $key, mixed $default = null): mixed;

    public function hasOption(string $key): bool;

    /**
     * @return array<string, mixed>
     */
    public function options(): array;
}
