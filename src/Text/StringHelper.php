<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Text;

/**
 * String operations for dirty data: Unicode spaces and invisible characters, typographic punctuation, accents, invalid
 * encodings, multibyte-aware case changes (falling back on byte functions when ext-mbstring is not loaded).
 *
 * Used by the generic transformers, and available to custom transformers and bridges.
 */
final class StringHelper
{
    /**
     * Unicode spaces commonly found in exported files, besides the ASCII whitespace: replaced by regular spaces.
     */
    public const UNICODE_SPACES = [
        "\u{00A0}", // no-break space
        "\u{1680}",
        "\u{2000}", "\u{2001}", "\u{2002}", "\u{2003}", "\u{2004}", "\u{2005}", "\u{2006}",
        "\u{2007}", // figure space
        "\u{2008}",
        "\u{2009}", // thin space
        "\u{200A}",
        "\u{202F}", // narrow no-break space
        "\u{205F}",
        "\u{3000}",
    ];

    /**
     * Invisible characters (zero width, byte order mark, soft hyphen): removed, since they never separate words.
     */
    public const INVISIBLE_CHARACTERS = [
        "\u{00AD}", // soft hyphen
        "\u{200B}", // zero width space
        "\u{200C}", // zero width non-joiner
        "\u{200D}", // zero width joiner
        "\u{2060}", // word joiner
        "\u{FEFF}", // byte order mark / zero width no-break space
    ];

    /**
     * Typographic punctuation and its plain equivalent.
     */
    public const TYPOGRAPHIC_PUNCTUATION = [
        "\u{2018}" => "'", "\u{2019}" => "'", "\u{201A}" => "'", "\u{201B}" => "'", "\u{2032}" => "'",
        "\u{201C}" => '"', "\u{201D}" => '"', "\u{201E}" => '"', "\u{00AB}" => '"', "\u{00BB}" => '"', "\u{2033}" => '"',
        "\u{2010}" => '-', "\u{2011}" => '-', "\u{2012}" => '-', "\u{2013}" => '-', "\u{2014}" => '-', "\u{2212}" => '-',
        "\u{2026}" => '...',
    ];

    /**
     * Accented Latin characters and their unaccented equivalent, used when ext-intl is not loaded.
     */
    private const ACCENTS = [
        'À' => 'A', 'Á' => 'A', 'Â' => 'A', 'Ã' => 'A', 'Ä' => 'A', 'Å' => 'A', 'Æ' => 'AE', 'Ç' => 'C',
        'È' => 'E', 'É' => 'E', 'Ê' => 'E', 'Ë' => 'E', 'Ì' => 'I', 'Í' => 'I', 'Î' => 'I', 'Ï' => 'I',
        'Ð' => 'D', 'Ñ' => 'N', 'Ò' => 'O', 'Ó' => 'O', 'Ô' => 'O', 'Õ' => 'O', 'Ö' => 'O', 'Ø' => 'O',
        'Ù' => 'U', 'Ú' => 'U', 'Û' => 'U', 'Ü' => 'U', 'Ý' => 'Y', 'Þ' => 'TH', 'ß' => 'ss',
        'à' => 'a', 'á' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a', 'å' => 'a', 'æ' => 'ae', 'ç' => 'c',
        'è' => 'e', 'é' => 'e', 'ê' => 'e', 'ë' => 'e', 'ì' => 'i', 'í' => 'i', 'î' => 'i', 'ï' => 'i',
        'ð' => 'd', 'ñ' => 'n', 'ò' => 'o', 'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o', 'ø' => 'o',
        'ù' => 'u', 'ú' => 'u', 'û' => 'u', 'ü' => 'u', 'ý' => 'y', 'þ' => 'th', 'ÿ' => 'y',
        'Œ' => 'OE', 'œ' => 'oe', 'Š' => 'S', 'š' => 's', 'Ž' => 'Z', 'ž' => 'z', 'Ÿ' => 'Y',
        'Ā' => 'A', 'ā' => 'a', 'Ă' => 'A', 'ă' => 'a', 'Ą' => 'A', 'ą' => 'a', 'Ć' => 'C', 'ć' => 'c',
        'Č' => 'C', 'č' => 'c', 'Ď' => 'D', 'ď' => 'd', 'Đ' => 'D', 'đ' => 'd', 'Ē' => 'E', 'ē' => 'e',
        'Ė' => 'E', 'ė' => 'e', 'Ę' => 'E', 'ę' => 'e', 'Ě' => 'E', 'ě' => 'e', 'Ğ' => 'G', 'ğ' => 'g',
        'Ī' => 'I', 'ī' => 'i', 'Į' => 'I', 'į' => 'i', 'İ' => 'I', 'ı' => 'i', 'Ł' => 'L', 'ł' => 'l',
        'Ń' => 'N', 'ń' => 'n', 'Ň' => 'N', 'ň' => 'n', 'Ō' => 'O', 'ō' => 'o', 'Ő' => 'O', 'ő' => 'o',
        'Ř' => 'R', 'ř' => 'r', 'Ś' => 'S', 'ś' => 's', 'Ş' => 'S', 'ş' => 's', 'Ť' => 'T', 'ť' => 't',
        'Ū' => 'U', 'ū' => 'u', 'Ů' => 'U', 'ů' => 'u', 'Ű' => 'U', 'ű' => 'u', 'Ź' => 'Z', 'ź' => 'z',
        'Ż' => 'Z', 'ż' => 'z',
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
     * Replaces the Unicode spaces by regular spaces and removes the invisible characters.
     */
    public static function normalizeSpaces(string $value): string
    {
        return str_replace(self::INVISIBLE_CHARACTERS, '', str_replace(self::UNICODE_SPACES, ' ', $value));
    }

    /**
     * Replaces typographic quotes, dashes, minus signs and ellipses by their plain equivalent.
     */
    public static function normalizePunctuation(string $value): string
    {
        return strtr($value, self::TYPOGRAPHIC_PUNCTUATION);
    }

    /**
     * Removes the accents ("Élodie" gives "Elodie"), with ext-intl when loaded, else with a table of Latin characters.
     */
    public static function removeAccents(string $value, ?bool $useIntl = null): string
    {
        if (($useIntl ?? class_exists(\Normalizer::class)) && self::isUtf8($value)) {
            $decomposed = \Normalizer::normalize($value, \Normalizer::FORM_D);

            if (\is_string($decomposed)) {
                $value = preg_replace('/\p{Mn}+/u', '', $decomposed) ?? $value;
            }
        }

        return strtr($value, self::ACCENTS);
    }

    public static function isUtf8(string $value): bool
    {
        return 1 === preg_match('//u', $value);
    }

    /**
     * Converts a string to UTF-8 from the given encoding (e.g. "Windows-1252"), with ext-mbstring or ext-iconv.
     *
     * @return string|null null when no conversion is available or when it fails
     */
    public static function convertToUtf8(string $value, string $encoding): ?string
    {
        if (\function_exists('mb_convert_encoding')) {
            try {
                $converted = mb_convert_encoding($value, 'UTF-8', $encoding);
            } catch (\ValueError) {
                return null;
            }

            return \is_string($converted) && self::isUtf8($converted) ? $converted : null;
        }

        if (\function_exists('iconv')) {
            $converted = @iconv($encoding, 'UTF-8//IGNORE', $value);

            return \is_string($converted) && self::isUtf8($converted) ? $converted : null;
        }

        return null;
    }

    /**
     * Removes the bytes which are not valid UTF-8.
     */
    public static function stripInvalidUtf8(string $value): string
    {
        if (self::isUtf8($value)) {
            return $value;
        }

        if (\function_exists('mb_convert_encoding')) {
            $previous = ini_get('mbstring.substitute_character');
            ini_set('mbstring.substitute_character', 'none');
            $cleaned = mb_convert_encoding($value, 'UTF-8', 'UTF-8');
            ini_set('mbstring.substitute_character', false === $previous ? '' : $previous);

            if (\is_string($cleaned) && self::isUtf8($cleaned)) {
                return $cleaned;
            }
        }

        // Keeps the valid UTF-8 sequences only
        preg_match_all('/[\x00-\x7F]|[\xC2-\xDF][\x80-\xBF]|[\xE0-\xEF][\x80-\xBF]{2}|[\xF0-\xF4][\x80-\xBF]{3}/', $value, $matches);

        return implode('', $matches[0]);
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
