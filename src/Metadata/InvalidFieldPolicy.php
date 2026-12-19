<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Metadata;

/**
 * What happens to a row when the value of one of its fields is invalid: a validation error of its source or of one of
 * its steps (a date which cannot be read, a malformed phone number...).
 *
 * The technical errors (an unexpected exception, an invalid configuration) always make the row invalid, whatever the
 * policy: they reveal a bug, not bad data.
 */
enum InvalidFieldPolicy: string
{
    /**
     * The row is invalid (default).
     */
    case Error = 'error';

    /**
     * The field is set to null, and the error is kept as a warning of the row: the row stays valid.
     */
    case Null = 'null';

    /**
     * The field keeps its last valid value: the value given to the failing step (e.g. the cleaned text of a phone
     * number which cannot be parsed), null when its source cannot be read. The error is kept as a warning of the row:
     * the row stays valid.
     */
    case Keep = 'keep';

    /**
     * The row is skipped (reason "invalid_field"), and the error is kept as a warning of the row.
     */
    case Skip = 'skip';

    /**
     * Whether the row stays valid, the error being a warning.
     */
    public function keepsRow(): bool
    {
        return self::Null === $this || self::Keep === $this;
    }
}
