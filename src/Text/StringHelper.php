<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Text;

use Symfony\Component\String\UnicodeString;

use function Symfony\Component\String\u;

/**
 * The string operations the engine needs to compare dirty names and values (columns, row conditions): Unicode spaces and
 * invisible characters, accents (with symfony/string), lower case.
 *
 * To clean values, use the normalizers (ang3/php-normalizer), whose StringHelper covers much more.
 *
 * @internal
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

    public static function lower(string $value): string
    {
        return 1 === preg_match('//u', $value) ? u($value)->lower()->toString() : strtolower($value);
    }

    /**
     * Replaces the Unicode spaces by regular spaces and removes the invisible characters.
     */
    public static function normalizeSpaces(string $value): string
    {
        return str_replace(self::INVISIBLE_CHARACTERS, '', str_replace(self::UNICODE_SPACES, ' ', $value));
    }

    /**
     * Removes the accents of the Latin letters ("Élodie" gives "Elodie"), with symfony/string: the diacritics are removed
     * from the canonical decomposition, and the Latin letters without decomposition ("Ø", "Æ"...) are transliterated.
     */
    public static function removeAccents(string $value): string
    {
        if (1 !== preg_match('//u', $value) || 1 !== preg_match('/[^\x00-\x7F]/', $value)) {
            return $value;
        }

        $value = u($value)->normalize(UnicodeString::NFD)->toString();
        $value = (string) preg_replace('/(\p{Latin})\p{Mn}+/u', '$1', $value);
        $value = u($value)->normalize(UnicodeString::NFC)->toString();

        return (string) preg_replace_callback('/[\x{00C0}-\x{024F}\x{1E00}-\x{1EFF}]/u', static function (array $matches): string {
            $ascii = u($matches[0])->ascii()->toString();

            // A transliteration made of letters only: "?" or "*" (iconv on musl) means none
            return 1 === preg_match('/^[A-Za-z]+$/', $ascii) ? $ascii : $matches[0];
        }, $value);
    }
}
