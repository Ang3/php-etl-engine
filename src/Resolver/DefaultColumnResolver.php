<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Resolver;

use Ang3\Component\ETL\Contract\ColumnResolverInterface;
use Ang3\Component\ETL\Contract\ContextInterface;
use Ang3\Component\ETL\Metadata\FieldSourceMetadata;

/**
 * Finds the column of a source by its exact name only: the key, then the aliases.
 *
 * Use NormalizingColumnResolver to tolerate variations of case, spacing and accents.
 */
final readonly class DefaultColumnResolver implements ColumnResolverInterface
{
    public function resolve(FieldSourceMetadata $source, ContextInterface $context): ?string
    {
        foreach ($source->candidates() as $candidate) {
            if ($context->hasInput($candidate)) {
                return $candidate;
            }
        }

        return null;
    }
}
