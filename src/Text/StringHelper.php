<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Text;

/**
 * The string operations the engine needs to compare dirty names and values (columns, row conditions): Unicode spaces and
 * invisible characters, accents, lower case.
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

    public static function lower(string $value): string
    {
        return \function_exists('mb_strtolower') ? mb_strtolower($value, 'UTF-8') : strtolower($value);
    }

    /**
     * Replaces the Unicode spaces by regular spaces and removes the invisible characters.
     */
    public static function normalizeSpaces(string $value): string
    {
        return str_replace(self::INVISIBLE_CHARACTERS, '', str_replace(self::UNICODE_SPACES, ' ', $value));
    }

    /**
     * Removes the accents ("Élodie" gives "Elodie"), with ext-intl when loaded, else with a table of Latin characters.
     */
    public static function removeAccents(string $value, ?bool $useIntl = null): string
    {
        if (($useIntl ?? class_exists(\Normalizer::class)) && 1 === preg_match('//u', $value)) {
            $decomposed = \Normalizer::normalize($value, \Normalizer::FORM_D);

            if (\is_string($decomposed)) {
                $value = preg_replace('/\p{Mn}+/u', '', $decomposed) ?? $value;
            }
        }

        return strtr($value, self::ACCENTS);
    }
}
