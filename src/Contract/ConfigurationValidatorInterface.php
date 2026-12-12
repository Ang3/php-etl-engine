<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Contract;

use Ang3\Component\ETL\Configuration\ConfigurationViolation;
use Ang3\Component\ETL\Definition\Definition;

/**
 * Checks that a definition can be executed: every referenced component exists and every option is valid.
 */
interface ConfigurationValidatorInterface
{
    /**
     * @return list<ConfigurationViolation> an empty list when the definition is valid
     */
    public function validate(Definition $definition): array;
}
