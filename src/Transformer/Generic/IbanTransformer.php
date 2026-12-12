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
use Ang3\Component\ETL\Text\StringHelper;
use Ang3\Component\ETL\Transformer\TransformerTrait;

/**
 * Cleans IBANs and checks what never changes (ISO 13616): the structure and the check digits (modulo 97).
 *
 * Dirty values are cleaned first: spaces (Unicode ones included), invisible characters, dashes, dots, an "IBAN" prefix,
 * lower case. The length of each country follows the SWIFT IBAN registry, which evolves: to check it, add a validation
 * step relying on a maintained registry (e.g. the Iban constraint of ang3/php-etl-validator-transformer).
 *
 * - "countries": accepted country codes (all by default);
 * - "format": "compact" (default, e.g. "FR7630006000011234567890189") or "print" (groups of four characters);
 * - "on_invalid": "error" (default), "null" or "pass" (the cleaned value is returned unchanged).
 *
 * Null and empty values are returned as null.
 */
final class IbanTransformer implements FieldTransformerInterface
{
    use TransformerTrait;

    public const NAME = 'iban';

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

        return self::hasValidCheckDigits($iban) ? null : 'invalid check digits';
    }
}
