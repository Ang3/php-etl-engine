<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Contract;

use Ang3\Component\ETL\Exception\ValidationEtlException;

/**
 * Checks rules involving several values of the same row (e.g. "B is required when A is X"), once every field is valid.
 */
interface RowValidatorInterface extends ConfigurableComponentInterface
{
    /**
     * @param array<string, mixed> $options options already resolved against self::optionsSchema()
     *
     * @throws ValidationEtlException when the row breaks the rule (e.g. RowValidationException)
     */
    public function validate(array $options, ContextInterface $context): void;
}
