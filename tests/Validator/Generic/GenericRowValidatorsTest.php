<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Tests\Validator\Generic;

use Ang3\Component\ETL\Context\DefaultContext;
use Ang3\Component\ETL\Contract\DatasetInterface;
use Ang3\Component\ETL\Contract\RowValidatorInterface;
use Ang3\Component\ETL\Exception\InvalidConfigurationException;
use Ang3\Component\ETL\Exception\RowValidationException;
use Ang3\Component\ETL\Metadata\RowMetadata;
use Ang3\Component\ETL\Validator\Generic\AtLeastOneValidator;
use Ang3\Component\ETL\Validator\Generic\CompareValidator;
use Ang3\Component\ETL\Validator\Generic\GenericRowValidators;
use Ang3\Component\ETL\Validator\Generic\RequiredValidator;
use PHPUnit\Framework\TestCase;

final class GenericRowValidatorsTest extends TestCase
{
    public function testRegistry(): void
    {
        self::assertSame(['required', 'at_least_one', 'compare'], array_keys(GenericRowValidators::registry()->all()));
    }

    public function testRequired(): void
    {
        $validator = new RequiredValidator();

        $this->assertValid($validator, ['fields' => ['a', 'b']], ['a' => 'x', 'b' => 0]);

        $exception = $this->assertInvalid($validator, ['fields' => ['a', 'b', 'c']], ['a' => 'x', 'b' => ' ']);
        self::assertSame(['b', 'c'], $exception->fields());
        self::assertSame('required', $exception->validator());
        self::assertSame('b, c', $exception->errorParameters()['fields']);
    }

    public function testConditionallyRequired(): void
    {
        $validator = new RequiredValidator();
        $options = ['fields' => ['company'], 'when_field' => 'type', 'when_operator' => 'in', 'when_values' => ['company', 'association']];

        $this->assertValid($validator, $options, ['type' => 'person']);
        $this->assertValid($validator, $options, ['type' => 'company', 'company' => 'ACME']);
        $this->assertInvalid($validator, $options, ['type' => 'Association']);
    }

    public function testRequiredNeedsFields(): void
    {
        $this->expectException(InvalidConfigurationException::class);

        (new RequiredValidator())->optionsSchema()->resolve(['fields' => []]);
    }

    public function testAtLeastOne(): void
    {
        $validator = new AtLeastOneValidator();

        $this->assertValid($validator, ['fields' => ['email', 'phone']], ['phone' => '0102030405']);
        $this->assertValid($validator, ['fields' => ['a', 'b', 'c'], 'min' => 2], ['a' => 1, 'c' => 2]);

        $exception = $this->assertInvalid($validator, ['fields' => ['a', 'b', 'c'], 'min' => 2], ['a' => 1]);
        self::assertSame(1, $exception->errorParameters()['filled']);
    }

    public function testCompare(): void
    {
        $validator = new CompareValidator();
        $dates = ['start' => new \DateTimeImmutable('2024-01-01'), 'end' => new \DateTimeImmutable('2024-02-01')];

        $this->assertValid($validator, ['left' => 'end', 'operator' => 'gte', 'right' => 'start'], $dates);
        $this->assertInvalid($validator, ['left' => 'start', 'operator' => 'gt', 'right' => 'end'], $dates);
        $this->assertValid($validator, ['left' => 'paid', 'operator' => 'lte', 'right' => 'total'], ['paid' => 500, 'total' => 1000]);
        $this->assertValid($validator, ['left' => 'amount', 'operator' => 'neq', 'value' => 0], ['amount' => 1.5]);
        $this->assertValid($validator, ['left' => 'code', 'operator' => 'lt', 'value' => 'B'], ['code' => 'A']);
        $this->assertValid($validator, ['left' => 'amount', 'operator' => 'gt', 'value' => 0], []);

        $exception = $this->assertInvalid($validator, ['left' => 'amount', 'operator' => 'gt', 'value' => 0, 'allow_missing' => false], []);
        self::assertSame('gt', $exception->errorParameters()['operator']);

        $exception = $this->assertInvalid($validator, ['left' => 'amount', 'operator' => 'gt', 'value' => 0], ['amount' => -1]);
        self::assertSame('The value "amount" must be > "0".', $exception->getMessage());
    }

    public function testComparingDifferentKindsOfValuesIsATechnicalError(): void
    {
        $this->expectException(\LogicException::class);

        (new CompareValidator())->validate(
            (new CompareValidator())->optionsSchema()->resolve(['left' => 'a', 'operator' => 'eq', 'right' => 'b']),
            $this->makeContext(['a' => 1, 'b' => new \DateTimeImmutable()]),
        );
    }

    /**
     * @param array<string, mixed> $options
     * @param array<string, mixed> $values
     */
    private function assertValid(RowValidatorInterface $validator, array $options, array $values): void
    {
        $validator->validate($validator->optionsSchema()->resolve($options), $this->makeContext($values));
        $this->addToAssertionCount(1);
    }

    /**
     * @param array<string, mixed> $options
     * @param array<string, mixed> $values
     */
    private function assertInvalid(RowValidatorInterface $validator, array $options, array $values): RowValidationException
    {
        try {
            $validator->validate($validator->optionsSchema()->resolve($options), $this->makeContext($values));
        } catch (RowValidationException $exception) {
            return $exception;
        }

        self::fail('The row was expected to be invalid.');
    }

    /**
     * @param array<string, mixed> $values
     */
    private function makeContext(array $values): DefaultContext
    {
        return new DefaultContext($this->createStub(DatasetInterface::class), new RowMetadata(), new RowMetadata($values));
    }
}
