<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Transformer\Generic;

/**
 * Multibyte-aware string operations, falling back on byte functions when ext-mbstring is not loaded.
 *
 * @internal
 */
final class StringHelper
{
    /**
     * Unicode spaces commonly found in exported files, besides the ASCII whitespace.
     */
    public const UNICODE_SPACES = [
        "\u{00A0}", // no-break space
        "\u{2000}", "\u{2001}", "\u{2002}", "\u{2003}", "\u{2004}", "\u{2005}", "\u{2006}",
        "\u{2007}", // figure space
        "\u{2008}",
        "\u{2009}", // thin space
        "\u{200A}",
        "\u{200B}", // zero width space
        "\u{202F}", // narrow no-break space
        "\u{205F}",
        "\u{3000}",
        "\u{FEFF}", // byte order mark / zero width no-break space
    ];

    public static function upper(string $value): string
    {
        return \function_exists('mb_strtoupper') ? mb_strtoupper($value, 'UTF-8') : strtoupper($value);
    }

    public static function lower(string $value): string
    {
        return \function_exists('mb_strtolower') ? mb_strtolower($value, 'UTF-8') : strtolower($value);
    }

    /**
     * Upper-cases the first character, leaving the others unchanged.
     */
    public static function capitalize(string $value): string
    {
        if ('' === $value) {
            return '';
        }

        if (!\function_exists('mb_substr')) {
            return ucfirst($value);
        }

        return self::upper(mb_substr($value, 0, 1, 'UTF-8')).mb_substr($value, 1, null, 'UTF-8');
    }

    /**
     * Lower-cases the value, then upper-cases the first character and every character following a delimiter.
     */
    public static function title(string $value, string $delimiters): string
    {
        $characters = self::split(self::lower($value));
        $delimiterCharacters = self::split($delimiters);
        $capitalizeNext = true;

        foreach ($characters as $index => $character) {
            if ($capitalizeNext) {
                $characters[$index] = self::upper($character);
            }

            $capitalizeNext = \in_array($character, $delimiterCharacters, true);
        }

        return implode('', $characters);
    }

    /**
     * Replaces the Unicode spaces by regular spaces.
     */
    public static function normalizeSpaces(string $value): string
    {
        return str_replace(self::UNICODE_SPACES, ' ', $value);
    }

    /**
     * @return list<string>
     */
    private static function split(string $value): array
    {
        if ('' === $value) {
            return [];
        }

        $characters = preg_split('//u', $value, -1, \PREG_SPLIT_NO_EMPTY);

        // Invalid UTF-8: fall back on bytes
        return false === $characters ? str_split($value) : $characters;
    }
}
