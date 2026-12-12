<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Column;

use Ang3\Component\ETL\Transformer\Generic\StringHelper;

/**
 * Normalizes column names so that the variations of the same name match: " Order  ID ", "ORDER ID" and "order id".
 *
 * Unicode spaces and invisible characters are always handled. By default, names are trimmed, inner spaces collapsed,
 * and compared case- and accent-insensitively. With "separatorsAsSpaces", "_", "-" and "." count as spaces, so that
 * "order_id" matches "Order ID".
 */
final readonly class ColumnNormalizer
{
    public function __construct(
        public bool $caseSensitive = false,
        public bool $ignoreAccents = true,
        public bool $separatorsAsSpaces = false,
    ) {
    }

    public function normalize(string $column): string
    {
        $column = StringHelper::normalizeSpaces($column);

        if ($this->separatorsAsSpaces) {
            $column = str_replace(['_', '-', '.'], ' ', $column);
        }

        $column = trim(preg_replace('/\s+/u', ' ', $column) ?? $column);

        if ($this->ignoreAccents) {
            $column = StringHelper::removeAccents($column);
        }

        return $this->caseSensitive ? $column : StringHelper::lower($column);
    }
}
