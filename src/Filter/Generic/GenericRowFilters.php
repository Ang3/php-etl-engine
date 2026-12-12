<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Filter\Generic;

use Ang3\Component\ETL\Contract\RowFilterInterface;
use Ang3\Component\ETL\Registry\ComponentRegistry;

/**
 * Entry point to the generic row filters shipped with the library.
 */
final class GenericRowFilters
{
    /**
     * @return list<RowFilterInterface>
     */
    public static function all(): array
    {
        return [new BlankRowFilter(), new ValueFilter()];
    }

    /**
     * Creates a row filter registry holding the generic filters, followed by the given ones.
     *
     * @param iterable<RowFilterInterface> $filters
     *
     * @return ComponentRegistry<RowFilterInterface>
     */
    public static function registry(iterable $filters = []): ComponentRegistry
    {
        /** @var ComponentRegistry<RowFilterInterface> $registry */
        $registry = new ComponentRegistry(self::all(), 'row filter');

        foreach ($filters as $filter) {
            $registry->add($filter);
        }

        return $registry;
    }
}
