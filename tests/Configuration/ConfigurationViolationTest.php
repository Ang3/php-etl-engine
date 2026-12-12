<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Tests\Configuration;

use Ang3\Component\ETL\Configuration\ConfigurationViolation;
use Ang3\Component\ETL\Configuration\ConfigurationViolationCode;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ConfigurationViolationTest extends TestCase
{
    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function providePaths(): iterable
    {
        yield 'key under key' => ['fields[0]', 'reference', 'fields[0].reference'];
        yield 'index under key' => ['options', '[1]', 'options[1]'];
        yield 'empty prefix' => ['', 'reference', 'reference'];
        yield 'empty path' => ['fields[0]', '', 'fields[0]'];
    }

    #[DataProvider('providePaths')]
    public function testPathsAreJoined(string $prefix, string $path, string $expected): void
    {
        self::assertSame($expected, ConfigurationViolation::joinPath($prefix, $path));
    }

    public function testPrefixedCopyKeepsEverythingElse(): void
    {
        $violation = new ConfigurationViolation('decimal_separator', ConfigurationViolationCode::InvalidOptionType, 'Bad type.', ['expected' => 'string']);
        $prefixed = $violation->withPathPrefix('fields[3].steps[1].options');

        self::assertSame('fields[3].steps[1].options.decimal_separator', $prefixed->path);
        self::assertSame(ConfigurationViolationCode::InvalidOptionType, $prefixed->code);
        self::assertSame('Bad type.', $prefixed->message);
        self::assertSame(['expected' => 'string'], $prefixed->parameters);
        self::assertSame('decimal_separator', $violation->path);
    }
}
