<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Contract\Enum;

/**
 * When a row filter runs.
 */
enum FilterPhase: string
{
    /**
     * On the raw input, before the fields: for the rows which do not follow the expected format (blank lines, total
     * lines, repeated headers...).
     */
    case BeforeFields = 'before_fields';

    /**
     * On the normalized values, once every field is valid: for business exclusions (e.g. zero amounts).
     */
    case AfterFields = 'after_fields';
}
