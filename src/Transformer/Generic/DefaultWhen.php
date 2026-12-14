<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Transformer\Generic;

/**
 * When a value is missing, for the default value transformer.
 */
enum DefaultWhen: string
{
    /**
     * Null only.
     */
    case Null = 'null';

    /**
     * Null, an empty string or an empty array.
     */
    case Empty = 'empty';

    /**
     * Also a string made of whitespace only, Unicode spaces included.
     */
    case Blank = 'blank';
}
