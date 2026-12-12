<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Configuration;

enum ConfigurationViolationCode: string
{
    case InvalidStructure = 'invalid_structure';
    case UnsupportedVersion = 'unsupported_version';
    case DuplicateReference = 'duplicate_reference';
    case UnknownComponent = 'unknown_component';
    case UnknownOption = 'unknown_option';
    case MissingOption = 'missing_option';
    case InvalidOptionType = 'invalid_option_type';
    case InvalidOptionValue = 'invalid_option_value';
}
