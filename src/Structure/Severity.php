<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Structure;

enum Severity: string
{
    /**
     * The data cannot be processed as expected.
     */
    case Error = 'error';

    /**
     * The data can be processed, but something deserves attention.
     */
    case Warning = 'warning';
}
