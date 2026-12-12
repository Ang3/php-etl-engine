<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Dataset;

use Ang3\Component\ETL\Contract\DatasetInterface;
use Ang3\Component\ETL\Contract\RowInterface;
use Ang3\Component\ETL\Metadata\FieldMetadata;
use Ang3\Component\ETL\Metadata\IndexedRowMetadata;

/**
 * Ready-to-use dataset: the fields to process and the rows, given as any iterable.
 *
 * Give a generator to stream the rows from their source (file, database cursor...): they are then read one at a time.
 */
final readonly class Dataset implements DatasetInterface
{
    /**
     * @param list<FieldMetadata>    $fields
     * @param iterable<RowInterface> $rows
     */
    public function __construct(
        private array $fields,
        private iterable $rows,
    ) {
    }

    /**
     * Creates a dataset from rows given as plain arrays, wrapped on the fly into positioned rows.
     *
     * @param list<FieldMetadata>            $fields
     * @param iterable<array<string, mixed>> $rows
     * @param int|null                       $firstSourceLineNumber line number of the first row in its source
     *                                                              (e.g. 2 for a CSV file with a header line), null if unknown
     */
    public static function fromArrays(array $fields, iterable $rows, ?int $firstSourceLineNumber = null): self
    {
        $positionedRows = (static function () use ($rows, $firstSourceLineNumber): \Generator {
            $index = 0;

            foreach ($rows as $row) {
                yield new IndexedRowMetadata($row, $index, null === $firstSourceLineNumber ? null : $firstSourceLineNumber + $index);
                ++$index;
            }
        })();

        return new self($fields, $positionedRows);
    }

    public function getFields(): array
    {
        return $this->fields;
    }

    public function getRows(): iterable
    {
        return $this->rows;
    }
}
