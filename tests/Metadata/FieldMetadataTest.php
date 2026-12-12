<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Tests\Metadata;

use Ang3\Component\ETL\Metadata\ComponentMetadata;
use Ang3\Component\ETL\Metadata\FieldMetadata;
use Ang3\Component\ETL\Metadata\FieldTargetMetadata;
use PHPUnit\Framework\TestCase;

final class FieldMetadataTest extends TestCase
{
    public function testFieldWithoutTargetIsVirtual(): void
    {
        $field = new FieldMetadata(reference: 'ref');

        self::assertTrue($field->isVirtual());
        self::assertFalse($field->hasTarget());
    }

    public function testFieldWithTargetIsNotVirtual(): void
    {
        $field = new FieldMetadata(reference: 'ref', target: new FieldTargetMetadata('subject', 'field'));

        self::assertFalse($field->isVirtual());
        self::assertTrue($field->hasTarget());
    }

    public function testStepsAreOptional(): void
    {
        $step = new ComponentMetadata('trim', ['characters' => ' ']);

        self::assertSame([], (new FieldMetadata(reference: 'ref'))->steps);
        self::assertFalse((new FieldMetadata(reference: 'ref'))->hasSteps());
        self::assertTrue((new FieldMetadata(reference: 'ref', steps: [$step]))->hasSteps());
        self::assertSame(['characters' => ' '], $step->options);
    }

    public function testGetOptionReturnsDefaultWhenMissing(): void
    {
        $field = new FieldMetadata(reference: 'ref');

        self::assertNull($field->getMetadata('missing'));
        self::assertSame('fallback', $field->getMetadata('missing', 'fallback'));
    }

    public function testGetOptionReturnsTheStoredValue(): void
    {
        $field = new FieldMetadata(reference: 'ref', metadata: ['format' => 'Y-m-d']);

        self::assertSame('Y-m-d', $field->getMetadata('format'));
    }
}
