<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Validator\Generic;

use Ang3\Component\ETL\Contract\RowValidatorInterface;
use Ang3\Component\ETL\Registry\ComponentRegistry;

/**
 * Entry point to the generic row validators shipped with the library.
 */
final class GenericRowValidators
{
    /**
     * @return list<RowValidatorInterface>
     */
    public static function all(): array
    {
        return [new RequiredValidator(), new AtLeastOneValidator(), new CompareValidator()];
    }

    /**
     * Creates a row validator registry holding the generic validators, followed by the given ones.
     *
     * @param iterable<RowValidatorInterface> $validators
     *
     * @return ComponentRegistry<RowValidatorInterface>
     */
    public static function registry(iterable $validators = []): ComponentRegistry
    {
        /** @var ComponentRegistry<RowValidatorInterface> $registry */
        $registry = new ComponentRegistry(self::all(), 'row validator');

        foreach ($validators as $validator) {
            $registry->add($validator);
        }

        return $registry;
    }
}
