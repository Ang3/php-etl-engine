<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Options;

enum OptionType: string
{
    case String = 'string';
    case Int = 'int';

    /**
     * Accepts integers too, resolved as floats.
     */
    case Float = 'float';

    /**
     * Accepts integers and floats, resolved as given.
     */
    case Number = 'number';
    case Bool = 'bool';

    /**
     * A list (sequential array), whose items may be typed with OptionDefinition::$itemType.
     */
    case List = 'list';

    /**
     * A key-value array, whose values may be typed with OptionDefinition::$itemType.
     *
     * Any array is accepted, since PHP turns numeric string keys into integers.
     */
    case Map = 'map';
    case Mixed = 'mixed';
}
