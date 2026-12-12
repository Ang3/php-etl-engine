<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Tests\Registry;

use Ang3\Component\ETL\Contract\ConfigurableComponentInterface;
use Ang3\Component\ETL\Contract\Enum\EtlErrorCode;
use Ang3\Component\ETL\Exception\UnknownComponentException;
use Ang3\Component\ETL\Options\OptionsSchema;
use Ang3\Component\ETL\Registry\ComponentRegistry;
use PHPUnit\Framework\TestCase;

final class ComponentRegistryTest extends TestCase
{
    public function testComponentsAreIndexedByName(): void
    {
        $trim = $this->makeComponent('trim');
        $date = $this->makeComponent('date');
        $registry = new ComponentRegistry([$trim], 'transformer');
        $registry->add($date);

        self::assertTrue($registry->has('trim'));
        self::assertFalse($registry->has('number'));
        self::assertSame($date, $registry->get('date'));
        self::assertSame(['trim' => $trim, 'date' => $date], $registry->all());
        self::assertSame('transformer', $registry->componentType());
    }

    public function testDuplicateNamesAreRejected(): void
    {
        $registry = new ComponentRegistry([$this->makeComponent('trim')], 'transformer');

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('A transformer named "trim" is already registered.');

        $registry->add($this->makeComponent('trim'));
    }

    public function testUnknownComponentsFail(): void
    {
        $registry = new ComponentRegistry(componentType: 'row filter');

        try {
            $registry->get('blank_row');
            self::fail('An exception was expected.');
        } catch (UnknownComponentException $exception) {
            self::assertSame('Unknown row filter "blank_row".', $exception->getMessage());
            self::assertSame(EtlErrorCode::UnknownComponent, $exception->errorCode());
            self::assertSame('blank_row', $exception->name());
            self::assertSame('row filter', $exception->componentType());
            self::assertSame(['name' => 'blank_row', 'component_type' => 'row filter'], $exception->errorParameters());
        }
    }

    private function makeComponent(string $name): ConfigurableComponentInterface
    {
        return new class($name) implements ConfigurableComponentInterface {
            public function __construct(private readonly string $name)
            {
            }

            public function name(): string
            {
                return $this->name;
            }

            public function optionsSchema(): OptionsSchema
            {
                return OptionsSchema::empty();
            }
        };
    }
}
