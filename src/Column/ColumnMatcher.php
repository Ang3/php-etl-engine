<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Column;

/**
 * Finds the column of a field among the available columns, from its candidates (key, then aliases).
 *
 * Each candidate is tried in order: first by its exact name, then by its normalized name. The first candidate found
 * wins. When a candidate matches several columns once normalized (e.g. "Name" and "NAME"), the lookup is ambiguous and
 * no column is chosen silently.
 *
 * The normalized names are cached (with a bounded size), since the same names are looked up for every row.
 */
final class ColumnMatcher
{
    private const MAX_CACHED_NAMES = 10000;

    /**
     * @var array<string, string>
     */
    private array $normalizedNames = [];

    public function __construct(private readonly ColumnNormalizer $normalizer = new ColumnNormalizer())
    {
    }

    public function normalizer(): ColumnNormalizer
    {
        return $this->normalizer;
    }

    public function normalize(string $name): string
    {
        if (isset($this->normalizedNames[$name])) {
            return $this->normalizedNames[$name];
        }

        if (\count($this->normalizedNames) >= self::MAX_CACHED_NAMES) {
            $this->normalizedNames = [];
        }

        return $this->normalizedNames[$name] = $this->normalizer->normalize($name);
    }

    /**
     * Indexes columns by normalized name, to be reused for several lookups.
     *
     * @param list<string> $columns
     *
     * @return array<string, list<string>>
     */
    public function index(array $columns): array
    {
        $index = [];

        foreach (array_unique($columns) as $column) {
            $index[$this->normalize($column)][] = $column;
        }

        return $index;
    }

    /**
     * @param list<string>                $candidates
     * @param \Closure(string): bool      $exists     whether a column exists with this exact name
     * @param array<string, list<string>> $index      normalized index of the available columns (see index())
     */
    public function lookup(array $candidates, \Closure $exists, array $index): ColumnLookup
    {
        $chosen = null;
        $ambiguous = [];
        $found = [];

        foreach ($candidates as $candidate) {
            $matches = $exists($candidate) ? [$candidate] : ($index[$this->normalize($candidate)] ?? []);

            if ([] === $matches) {
                continue;
            }

            array_push($found, ...$matches);

            if (null !== $chosen || [] !== $ambiguous) {
                continue;
            }

            if (\count($matches) > 1) {
                $ambiguous = $matches;
            } else {
                $chosen = $matches[0];
            }
        }

        return new ColumnLookup($chosen, $ambiguous, array_values(array_unique($found)));
    }
}
