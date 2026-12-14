<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Transformer\Generic;

/**
 * What a template does with a placeholder whose value is missing.
 */
enum MissingValue: string
{
    /**
     * Replaced by an empty string.
     */
    case Empty = 'empty';

    /**
     * Kept as written, e.g. "{name}".
     */
    case Keep = 'keep';

    /**
     * A validation error of the field.
     */
    case Error = 'error';
}
