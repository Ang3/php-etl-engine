<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Transformer\Generic;

use Ang3\Component\ETL\Contract\ContextInterface;
use Ang3\Component\ETL\Contract\Enum\EtlErrorCode;
use Ang3\Component\ETL\Contract\FieldTransformerInterface;
use Ang3\Component\ETL\Metadata\FieldMetadata;
use Ang3\Component\ETL\Options\OptionDefinition;
use Ang3\Component\ETL\Options\OptionsSchema;
use Ang3\Component\ETL\Options\OptionType;

/**
 * Cleans and validates IBANs (ISO 13616): structure, length of the country and check digits (modulo 97).
 *
 * Dirty values are cleaned first: spaces (Unicode ones included), invisible characters, dashes, dots, an "IBAN" prefix,
 * lower case. The length is checked for the countries of the IBAN registry; the IBANs of other countries are checked by
 * their structure and check digits only.
 *
 * - "countries": accepted country codes (all by default);
 * - "format": "compact" (default, e.g. "FR7630006000011234567890189") or "print" (groups of four characters);
 * - "on_invalid": "error" (default), "null" or "pass" (the cleaned value is returned unchanged).
 *
 * Null and empty values are returned as null.
 */
final class IbanTransformer implements FieldTransformerInterface
{
    use GenericTransformerTrait;

    public const NAME = 'iban';

    /**
     * IBAN length by country code (IBAN registry).
     */
    public const LENGTHS = [
        'AD' => 24, 'AE' => 23, 'AL' => 28, 'AT' => 20, 'AZ' => 28, 'BA' => 20, 'BE' => 16, 'BG' => 22, 'BH' => 22,
        'BI' => 27, 'BR' => 29, 'BY' => 28, 'CH' => 21, 'CR' => 22, 'CY' => 28, 'CZ' => 24, 'DE' => 22, 'DJ' => 27,
        'DK' => 18, 'DO' => 28, 'EE' => 20, 'EG' => 29, 'ES' => 24, 'FI' => 18, 'FK' => 18, 'FO' => 18, 'FR' => 27,
        'GB' => 22, 'GE' => 22, 'GI' => 23, 'GL' => 18, 'GR' => 27, 'GT' => 28, 'HN' => 28, 'HR' => 21, 'HU' => 28,
        'IE' => 22, 'IL' => 23, 'IQ' => 23, 'IS' => 26, 'IT' => 27, 'JO' => 30, 'KW' => 30, 'KZ' => 20, 'LB' => 28,
        'LC' => 32, 'LI' => 21, 'LT' => 20, 'LU' => 20, 'LV' => 21, 'LY' => 25, 'MC' => 27, 'MD' => 24, 'ME' => 22,
        'MK' => 19, 'MN' => 20, 'MR' => 27, 'MT' => 31, 'MU' => 30, 'NI' => 28, 'NL' => 18, 'NO' => 15, 'OM' => 23,
        'PK' => 24, 'PL' => 28, 'PS' => 29, 'PT' => 25, 'QA' => 29, 'RO' => 24, 'RS' => 22, 'RU' => 33, 'SA' => 24,
        'SC' => 31, 'SD' => 18, 'SE' => 24, 'SI' => 19, 'SK' => 24, 'SM' => 27, 'SO' => 23, 'ST' => 25, 'SV' => 28,
        'TL' => 23, 'TN' => 24, 'TR' => 26, 'UA' => 29, 'VA' => 22, 'VG' => 24, 'XK' => 20, 'YE' => 30,
    ];

    public function name(): string
    {
        return self::NAME;
    }

    public function optionsSchema(): OptionsSchema
    {
        return new OptionsSchema(
            new OptionDefinition('countries', OptionType::List, default: [], itemType: OptionType::String),
            new OptionDefinition('format', OptionType::String, default: 'compact', allowedValues: ['compact', 'print']),
            new OptionDefinition('on_invalid', OptionType::String, default: 'error', allowedValues: ['error', 'null', 'pass']),
        );
    }

    public function transform(mixed $value, array $options, FieldMetadata $field, ContextInterface $context): mixed
    {
        if (null === $value) {
            return null;
        }

        $iban = self::clean($this->stringify($value, $field));

        if ('' === $iban) {
            return null;
        }

        $countries = array_map('strtoupper', self::stringListOption($options, 'countries'));
        $error = self::validate($iban, $countries);

        if (null !== $error) {
            return match (self::stringOption($options, 'on_invalid')) {
                'null' => null,
                'pass' => $iban,
                default => throw $this->invalid($field, $value, EtlErrorCode::InvalidIban, sprintf('The value of field "%s" is not a valid IBAN: %s.', $field->reference, $error), ['expected' => 'a valid IBAN', 'reason' => $error]),
            };
        }

        return 'print' === self::stringOption($options, 'format') ? trim(chunk_split($iban, 4, ' ')) : $iban;
    }

    /**
     * Whether a cleaned IBAN has valid check digits (modulo 97 of the rearranged IBAN equals 1).
     */
    public static function hasValidCheckDigits(string $iban): bool
    {
        $rearranged = substr($iban, 4).substr($iban, 0, 4);
        $remainder = 0;

        foreach (str_split($rearranged) as $character) {
            $digits = ctype_digit($character) ? $character : (string) (\ord($character) - 55);

            foreach (str_split($digits) as $digit) {
                $remainder = ($remainder * 10 + (int) $digit) % 97;
            }
        }

        return 1 === $remainder;
    }

    private static function clean(string $value): string
    {
        $value = strtoupper(StringHelper::normalizeSpaces($value));
        $value = preg_replace('/^\s*IBAN\s*:?\s*/', '', $value) ?? $value;

        return preg_replace('/[\s\-.\/]+/', '', $value) ?? $value;
    }

    /**
     * @param list<string> $countries
     *
     * @return string|null the reason why the IBAN is invalid, null when it is valid
     */
    private static function validate(string $iban, array $countries): ?string
    {
        if (1 !== preg_match('/^[A-Z]{2}\d{2}[A-Z0-9]{11,30}$/', $iban)) {
            return 'invalid structure';
        }

        $country = substr($iban, 0, 2);

        if ([] !== $countries && !\in_array($country, $countries, true)) {
            return sprintf('country "%s" not accepted', $country);
        }

        if (isset(self::LENGTHS[$country]) && \strlen($iban) !== self::LENGTHS[$country]) {
            return sprintf('%d characters expected for country "%s"', self::LENGTHS[$country], $country);
        }

        return self::hasValidCheckDigits($iban) ? null : 'invalid check digits';
    }
}
