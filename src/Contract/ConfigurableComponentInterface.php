<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Contract;

use Ang3\Component\ETL\Options\OptionsSchema;

/**
 * A component addressable by a stable name and parameterized by options, so it can be declared by configuration.
 */
interface ConfigurableComponentInterface
{
    /**
     * Stable name, unique within the registry holding the component (e.g. "number", "date").
     */
    public function name(): string;

    /**
     * Options accepted by the component, validated once before processing.
     */
    public function optionsSchema(): OptionsSchema;
}
