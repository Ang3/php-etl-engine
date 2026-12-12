<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Resolver;

use Ang3\Component\ETL\Column\ColumnMatcher;
use Ang3\Component\ETL\Contract\ColumnResolverInterface;
use Ang3\Component\ETL\Contract\ContextInterface;
use Ang3\Component\ETL\Exception\AmbiguousColumnException;
use Ang3\Component\ETL\Metadata\FieldSourceMetadata;

/**
 * Finds the column of a source by its exact name, else by its normalized name (see ColumnNormalizer), each candidate
 * being tried in order — the same rules as the structure validation (see ColumnMatcher).
 *
 * The normalized index of the columns is computed once per dataset, from the keys of the first row, and recomputed only
 * for a row whose keys differ. A candidate matching several columns once normalized throws an AmbiguousColumnException
 * instead of choosing one silently.
 */
final class NormalizingColumnResolver implements ColumnResolverInterface
{
    /**
     * Normalized index of the columns of each dataset, with the number of columns indexed.
     *
     * @var \WeakMap<object, array{int, array<string, list<string>>}>
     */
    private \WeakMap $indexes;

    public function __construct(private readonly ColumnMatcher $matcher = new ColumnMatcher())
    {
        $this->indexes = new \WeakMap();
    }

    public function resolve(FieldSourceMetadata $source, ContextInterface $context): ?string
    {
        $candidates = $source->candidates();
        $exists = static fn (string $column): bool => $context->hasInput($column);
        [$indexedColumns, $index] = $this->indexes[$context->dataset()] ??= [\count($context->input()->all()), $this->indexRow($context)];
        $lookup = $this->matcher->lookup($candidates, $exists, $index);

        // The keys of this row differ from the ones indexed: index this row only
        if (!$this->isPresent($lookup->column, $lookup->ambiguous, $context) || (null === $lookup->column && !$lookup->isAmbiguous() && \count($context->input()->all()) !== $indexedColumns)) {
            $lookup = $this->matcher->lookup($candidates, $exists, $this->indexRow($context));
        }

        if ($lookup->isAmbiguous()) {
            throw new AmbiguousColumnException($candidates[0] ?? '', $lookup->ambiguous);
        }

        return $lookup->column;
    }

    /**
     * @return array<string, list<string>>
     */
    private function indexRow(ContextInterface $context): array
    {
        return $this->matcher->index(array_map('strval', array_keys($context->input()->all())));
    }

    /**
     * @param list<string> $ambiguous
     */
    private function isPresent(?string $column, array $ambiguous, ContextInterface $context): bool
    {
        foreach (null === $column ? $ambiguous : [$column] as $name) {
            if (!$context->hasInput($name)) {
                return false;
            }
        }

        return true;
    }
}
