<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Factory;

use Ang3\Component\ETL\Context\DefaultContext;
use Ang3\Component\ETL\Contract\ColumnResolverInterface;
use Ang3\Component\ETL\Contract\ContextFactoryInterface;
use Ang3\Component\ETL\Contract\ContextInterface;
use Ang3\Component\ETL\Contract\DatasetInterface;
use Ang3\Component\ETL\Contract\MutableRowInterface;
use Ang3\Component\ETL\Contract\RowInterface;

final readonly class DefaultContextFactory implements ContextFactoryInterface
{
    /**
     * @param ColumnResolverInterface|null $columnResolver tolerant lookup of the input columns, given to the contexts
     */
    public function __construct(private ?ColumnResolverInterface $columnResolver = null)
    {
    }

    public function create(
        DatasetInterface $dataset,
        RowInterface $input,
        MutableRowInterface $output,
        array $options = [],
    ): ContextInterface {
        return new DefaultContext($dataset, $input, $output, $options, $this->columnResolver);
    }
}
