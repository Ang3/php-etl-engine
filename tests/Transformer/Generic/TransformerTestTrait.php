<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Tests\Transformer\Generic;

use Ang3\Component\ETL\Context\DefaultContext;
use Ang3\Component\ETL\Contract\DatasetInterface;
use Ang3\Component\ETL\Contract\NamedFieldTransformerInterface;
use Ang3\Component\ETL\Exception\EtlException;
use Ang3\Component\ETL\Metadata\FieldMetadata;
use Ang3\Component\ETL\Metadata\RowMetadata;

trait TransformerTestTrait
{
    abstract protected function makeTransformer(): NamedFieldTransformerInterface;

    /**
     * @param array<string, mixed> $options
     * @param array<string, mixed> $input
     * @param array<string, mixed> $output
     */
    private function transform(mixed $value, array $options = [], array $input = [], array $output = []): mixed
    {
        $transformer = $this->makeTransformer();
        $context = new DefaultContext($this->createStub(DatasetInterface::class), new RowMetadata($input), new RowMetadata($output));

        return $transformer->transform($value, $transformer->optionsSchema()->resolve($options), new FieldMetadata('field', 'mixed'), $context);
    }

    /**
     * @param array<string, mixed> $options
     */
    private function transformError(mixed $value, array $options = []): EtlException
    {
        try {
            $this->transform($value, $options);
        } catch (EtlException $exception) {
            return $exception;
        }

        self::fail('The transformation was expected to fail.');
    }
}
