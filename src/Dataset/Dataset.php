<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Dataset;

use Ang3\Component\ETL\Contract\ColumnsAwareDatasetInterface;
use Ang3\Component\ETL\Contract\RowInterface;
use Ang3\Component\ETL\Definition\Definition;
use Ang3\Component\ETL\Metadata\FieldMetadata;
use Ang3\Component\ETL\Metadata\IndexedRowMetadata;

/**
 * Ready-to-use dataset: a definition (or simply a list of fields), the rows, given as any iterable, and optionally the
 * columns (e.g. the header of a file), to validate the structure of the data before the first row.
 *
 * Give a generator to stream the rows from their source (file, database cursor...): they are then read one at a time.
 */
final readonly class Dataset implements ColumnsAwareDatasetInterface
{
    private Definition $definition;

    /**
     * @param Definition|list<FieldMetadata> $definition
     * @param iterable<RowInterface>         $rows
     * @param list<string>|null              $columns    the columns of the data, null if unknown
     */
    public function __construct(
        Definition|array $definition,
        private iterable $rows,
        private ?array $columns = null,
    ) {
        $this->definition = $definition instanceof Definition ? $definition : new Definition($definition);
    }

    /**
     * Creates a dataset from rows given as plain arrays, wrapped on the fly into positioned rows.
     *
     * @param Definition|list<FieldMetadata> $definition
     * @param iterable<array<string, mixed>> $rows
     * @param int|null                       $firstSourceLineNumber line number of the first row in its source
     *                                                              (e.g. 2 for a CSV file with a header line), null if unknown
     * @param list<string>|null              $columns               the columns of the data, null if unknown
     */
    public static function fromArrays(Definition|array $definition, iterable $rows, ?int $firstSourceLineNumber = null, ?array $columns = null): self
    {
        $positionedRows = (static function () use ($rows, $firstSourceLineNumber): \Generator {
            $index = 0;

            foreach ($rows as $row) {
                yield new IndexedRowMetadata($row, $index, null === $firstSourceLineNumber ? null : $firstSourceLineNumber + $index);
                ++$index;
            }
        })();

        return new self($definition, $positionedRows, $columns);
    }

    public function getDefinition(): Definition
    {
        return $this->definition;
    }

    public function getRows(): iterable
    {
        return $this->rows;
    }

    public function getColumns(): ?array
    {
        return $this->columns;
    }
}
