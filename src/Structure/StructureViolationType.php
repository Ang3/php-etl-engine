<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Structure;

enum StructureViolationType: string
{
    /**
     * No column for a required field (error).
     */
    case MissingRequiredColumn = 'missing_required_column';

    /**
     * No column for an optional field: its default value will be used (warning).
     */
    case MissingColumn = 'missing_column';

    /**
     * The source of a field matches several columns once normalized, e.g. "Name" and "NAME" (error).
     */
    case AmbiguousColumn = 'ambiguous_column';

    /**
     * The source of a field matches several columns through its key and aliases: the first one is used (warning).
     */
    case MultipleCandidateColumns = 'multiple_candidate_columns';

    /**
     * A column used by no field (warning, or error when configured so).
     */
    case UnknownColumn = 'unknown_column';

    /**
     * The same column name appears several times (warning, error when a field uses it).
     */
    case DuplicateColumn = 'duplicate_column';

    /**
     * A column without name (warning).
     */
    case EmptyColumn = 'empty_column';
}
