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
use Ang3\Component\ETL\Exception\InvalidFieldValueException;
use Ang3\Component\ETL\Metadata\FieldMetadata;
use Ang3\Component\ETL\Options\OptionDefinition;
use Ang3\Component\ETL\Options\OptionsSchema;
use Ang3\Component\ETL\Options\OptionType;
use Ang3\Component\ETL\Text\StringHelper;
use Ang3\Component\ETL\Transformer\TransformerTrait;

/**
 * Parses a number written in any common notation, computing on the digits (never through floats) to stay exact.
 *
 * Parsing options:
 * - "decimal_separator": ".", "," or "auto" (both "." and "," present: the last one is decimal; a single separator
 *   occurring several times is a thousands separator, occurring once it is decimal — so "1,234" reads 1.234);
 * - "thousands_separators": characters removed from the number (e.g. [",", "'"]);
 * - "strip_whitespace" removes every space, Unicode ones included; "strip_currency_symbols" removes €, $, £...;
 *   "currency_codes" lists the ISO codes removed at the start or the end (EUR, USD... by default, [] to keep them);
 *   "strip_characters" removes any other character (e.g. "%");
 * - typographic minus signs and dashes are read as minus signs, typographic apostrophes as apostrophes, and a value
 *   which is not valid UTF-8 is read as Windows-1252;
 * - negative notations: "-1", "1-" ("allow_trailing_minus"), "(1)" ("allow_parentheses"); "+1" ("allow_leading_plus");
 *   "allow_negative" rejects negative numbers; "allow_exponent" accepts "1.5E3";
 * - "input_scale": number of implied decimals of the input (e.g. 2: "1999" is 19.99).
 *
 * Output options:
 * - "minor_units": returns an integer in minor units (e.g. 2: "19,99" gives 1999);
 * - "precision": number of decimals of the result;
 * - "rounding" when digits must be dropped: "error" (default), "half_up" (half away from zero), "half_even",
 *   "down" (toward zero) or "up" (away from zero);
 * - "output": "auto" (integer when there is no decimal, float otherwise), "int", "float" or "string" (exact decimal
 *   string, e.g. for arbitrary precision libraries); ignored when "minor_units" is set;
 * - "min" / "max": bounds of the parsed value (in major units).
 *
 * Null and empty values are returned as null.
 */
final class NumberTransformer implements FieldTransformerInterface
{
    use TransformerTrait;

    public const NAME = 'number';

    public const CURRENCY_CODES = ['EUR', 'USD', 'GBP', 'CHF', 'JPY', 'CNY', 'CAD', 'AUD', 'NZD', 'HKD', 'SGD', 'SEK', 'NOK', 'DKK', 'PLN', 'CZK', 'HUF', 'RON', 'BGN', 'TRY', 'RUB', 'UAH', 'INR', 'BRL', 'MXN', 'ARS', 'ZAR', 'MAD', 'DZD', 'TND', 'XOF', 'XAF', 'XPF', 'ILS', 'AED', 'SAR', 'KRW'];

    private const CURRENCY_SYMBOLS = ['€', '$', '£', '¥', '¤', '₹', '₽', '₩', '₺', '₪', '₫', '₦', '₱', '฿', '₴', '₸', '₼', '₾', '¢'];
    private const INT_MAX_DIGITS = '9223372036854775807';

    public function name(): string
    {
        return self::NAME;
    }

    public function optionsSchema(): OptionsSchema
    {
        $positive = static fn (mixed $value): ?string => null === $value || (\is_int($value) && $value >= 0) ? null : 'The value must be a positive integer.';

        return new OptionsSchema(
            new OptionDefinition('decimal_separator', OptionType::String, default: '.', allowedValues: ['.', ',', 'auto']),
            new OptionDefinition('thousands_separators', OptionType::List, default: [], itemType: OptionType::String),
            new OptionDefinition('strip_whitespace', OptionType::Bool, default: true),
            new OptionDefinition('strip_currency_symbols', OptionType::Bool, default: true),
            new OptionDefinition('currency_codes', OptionType::List, default: self::CURRENCY_CODES, itemType: OptionType::String),
            new OptionDefinition('strip_characters', OptionType::List, default: [], itemType: OptionType::String),
            new OptionDefinition('allow_leading_plus', OptionType::Bool, default: true),
            new OptionDefinition('allow_trailing_minus', OptionType::Bool, default: true),
            new OptionDefinition('allow_parentheses', OptionType::Bool, default: true),
            new OptionDefinition('allow_negative', OptionType::Bool, default: true),
            new OptionDefinition('allow_exponent', OptionType::Bool, default: false),
            new OptionDefinition('input_scale', OptionType::Int, default: 0, validator: $positive),
            new OptionDefinition('minor_units', OptionType::Int, nullable: true, validator: $positive),
            new OptionDefinition('precision', OptionType::Int, nullable: true, validator: $positive),
            new OptionDefinition('rounding', OptionType::String, default: 'error', allowedValues: ['error', 'half_up', 'half_even', 'down', 'up']),
            new OptionDefinition('output', OptionType::String, default: 'auto', allowedValues: ['auto', 'int', 'float', 'string']),
            new OptionDefinition('min', OptionType::Number, nullable: true),
            new OptionDefinition('max', OptionType::Number, nullable: true),
        );
    }

    public function transform(mixed $value, array $options, FieldMetadata $field, ContextInterface $context): mixed
    {
        if (null === $value) {
            return null;
        }

        if (\is_bool($value)) {
            throw $this->invalidNumber($field, $value, 'a number');
        }

        $parsed = $this->parse($value, $options, $field);

        if (null === $parsed) {
            return null;
        }

        [$negative, $integer, $fraction] = $parsed;
        [$integer, $fraction] = self::shift($integer, $fraction, -self::intOption($options, 'input_scale'));
        $this->checkBounds($value, $negative, $integer, $fraction, $options, $field);

        $rounding = self::stringOption($options, 'rounding');
        $minorUnits = self::nullableIntOption($options, 'minor_units');

        if (null !== $minorUnits) {
            [$integer, $fraction] = $this->round($value, $integer, $fraction, $minorUnits, $rounding, $field);

            return $this->toInt($value, $negative, $integer.$fraction, $field);
        }

        $precision = self::nullableIntOption($options, 'precision');

        if (null !== $precision) {
            [$integer, $fraction] = $this->round($value, $integer, $fraction, $precision, $rounding, $field);
        }

        $output = self::stringOption($options, 'output');

        if ('int' === $output) {
            [$integer] = $this->round($value, $integer, $fraction, 0, $rounding, $field);

            return $this->toInt($value, $negative, $integer, $field);
        }

        $fraction = null === $precision ? rtrim($fraction, '0') : $fraction;
        $string = ($negative ? '-' : '').$integer.('' !== $fraction ? '.'.$fraction : '');

        return match ($output) {
            'string' => $string,
            'float' => (float) $string,
            default => '' === rtrim($fraction, '0') && self::fitsInt($integer) ? (int) (($negative ? '-' : '').$integer) : (float) $string,
        };
    }

    /**
     * @param array<string, mixed> $options
     *
     * @return array{bool, string, string}|null sign, integer digits and fraction digits; null for an empty value
     */
    private function parse(mixed $value, array $options, FieldMetadata $field): ?array
    {
        if (\is_float($value)) {
            if (!is_finite($value)) {
                throw $this->invalidNumber($field, $value, 'a finite number');
            }

            $string = (string) $value;

            if (false !== stripos($string, 'e')) {
                $string = rtrim(rtrim(number_format($value, 20, '.', ''), '0'), '.');
            }
        } else {
            $string = $this->stringify($value, $field);
        }

        if (!StringHelper::isUtf8($string)) {
            $string = StringHelper::convertToUtf8($string, 'Windows-1252') ?? StringHelper::stripInvalidUtf8($string);
        }

        $string = trim(StringHelper::normalizePunctuation(StringHelper::normalizeSpaces($string)));

        if ('' === $string) {
            return null;
        }

        $string = $this->stripCurrencyCodes($string, self::stringListOption($options, 'currency_codes'));

        if (self::boolOption($options, 'strip_whitespace')) {
            $string = preg_replace('/\s+/u', '', $string) ?? $string;
        }

        $stripped = self::stringListOption($options, 'strip_characters');

        if (self::boolOption($options, 'strip_currency_symbols')) {
            array_push($stripped, ...self::CURRENCY_SYMBOLS);
        }

        $string = trim(str_replace($stripped, '', $string));

        // Only decoration (e.g. "EUR", "€"): not an empty value but an invalid number
        if ('' === $string) {
            throw $this->invalidNumber($field, $value, 'a number');
        }

        [$negative, $string] = $this->parseSign($value, $string, $options, $field);
        $exponent = 0;

        if (self::boolOption($options, 'allow_exponent') && 1 === preg_match('/^(.+?)[eE]([+-]?\d+)$/', $string, $matches)) {
            $string = $matches[1];
            $exponent = (int) $matches[2];
        }

        [$integer, $fraction] = $this->parseDigits($value, $string, $options, $field);
        [$integer, $fraction] = self::shift($integer, $fraction, $exponent);

        if ('0' === $integer && '' === rtrim($fraction, '0')) {
            $negative = false;
        }

        return [$negative, $integer, $fraction];
    }

    /**
     * Removes a currency code written before or after the number (e.g. "EUR 12" or "12 eur").
     *
     * @param list<string> $codes
     */
    private function stripCurrencyCodes(string $string, array $codes): string
    {
        if ([] === $codes) {
            return $string;
        }

        $alternatives = implode('|', array_map(static fn (string $code): string => preg_quote($code, '/'), $codes));

        return trim(preg_replace(sprintf('/^(?:%1$s)(?![a-z])|(?<![a-z])(?:%1$s)$/i', $alternatives), '', $string) ?? $string);
    }

    /**
     * @param array<string, mixed> $options
     *
     * @return array{bool, string}
     */
    private function parseSign(mixed $value, string $string, array $options, FieldMetadata $field): array
    {
        $negative = false;

        if (1 === preg_match('/^\((.+)\)$/', $string, $matches)) {
            if (!self::boolOption($options, 'allow_parentheses')) {
                throw $this->invalidNumber($field, $value, 'a number without parentheses');
            }

            $negative = true;
            $string = trim($matches[1]);
        }

        if (str_starts_with($string, '-')) {
            $negative = !$negative;
            $string = substr($string, 1);
        } elseif (str_starts_with($string, '+')) {
            if (!self::boolOption($options, 'allow_leading_plus')) {
                throw $this->invalidNumber($field, $value, 'a number without a leading plus sign');
            }

            $string = substr($string, 1);
        } elseif (str_ends_with($string, '-')) {
            if (!self::boolOption($options, 'allow_trailing_minus')) {
                throw $this->invalidNumber($field, $value, 'a number without a trailing minus sign');
            }

            $negative = !$negative;
            $string = substr($string, 0, -1);
        }

        if ($negative && !self::boolOption($options, 'allow_negative')) {
            throw $this->invalidNumber($field, $value, 'a positive number');
        }

        return [$negative, trim($string)];
    }

    /**
     * @param array<string, mixed> $options
     *
     * @return array{string, string}
     */
    private function parseDigits(mixed $value, string $string, array $options, FieldMetadata $field): array
    {
        $decimalSeparator = self::stringOption($options, 'decimal_separator');
        $thousandsSeparators = array_values(array_filter(
            self::stringListOption($options, 'thousands_separators'),
            static fn (string $separator): bool => '' !== $separator && $separator !== $decimalSeparator,
        ));
        $string = str_replace($thousandsSeparators, '', $string);

        if ('auto' === $decimalSeparator) {
            $lastDot = strrpos($string, '.');
            $lastComma = strrpos($string, ',');

            if (false !== $lastDot && false !== $lastComma) {
                $decimalSeparator = $lastDot > $lastComma ? '.' : ',';
                $string = str_replace('.' === $decimalSeparator ? ',' : '.', '', $string);
            } elseif (false !== $lastDot || false !== $lastComma) {
                $separator = false !== $lastDot ? '.' : ',';

                if (substr_count($string, $separator) > 1) {
                    $string = str_replace($separator, '', $string);
                }

                $decimalSeparator = $separator;
            } else {
                $decimalSeparator = '.';
            }
        }

        \assert('.' === $decimalSeparator || ',' === $decimalSeparator);
        $parts = explode($decimalSeparator, $string);

        if (\count($parts) > 2 || 1 !== preg_match('/^\d*$/', $parts[0]) || 1 !== preg_match('/^\d*$/', $parts[1] ?? '') || '' === $parts[0].($parts[1] ?? '')) {
            throw $this->invalidNumber($field, $value, sprintf('a number with "%s" as decimal separator', $decimalSeparator));
        }

        return [ltrim($parts[0], '0') ?: '0', $parts[1] ?? ''];
    }

    /**
     * @param array<string, mixed> $options
     */
    private function checkBounds(mixed $value, bool $negative, string $integer, string $fraction, array $options, FieldMetadata $field): void
    {
        $number = (float) (($negative ? '-' : '').$integer.'.'.($fraction ?: '0'));
        $min = self::nullableNumberOption($options, 'min');
        $max = self::nullableNumberOption($options, 'max');

        if (null !== $min && $number < $min) {
            throw $this->invalid($field, $value, EtlErrorCode::InvalidNumber, sprintf('The value of field "%s" must be greater than or equal to %s.', $field->reference, $min), ['min' => $min]);
        }

        if (null !== $max && $number > $max) {
            throw $this->invalid($field, $value, EtlErrorCode::InvalidNumber, sprintf('The value of field "%s" must be lower than or equal to %s.', $field->reference, $max), ['max' => $max]);
        }
    }

    /**
     * Keeps the given number of decimals, rounding the magnitude with the given mode.
     *
     * @return array{string, string}
     */
    private function round(mixed $value, string $integer, string $fraction, int $decimals, string $mode, FieldMetadata $field): array
    {
        $kept = str_pad(substr($fraction, 0, $decimals), $decimals, '0');
        $rest = substr($fraction, $decimals);

        if ('' === rtrim($rest, '0')) {
            return [$integer, $kept];
        }

        $roundUp = match ($mode) {
            'down' => false,
            'up' => true,
            'half_up' => $rest[0] >= '5',
            'half_even' => $rest[0] > '5' || ('5' === $rest[0] && ('' !== rtrim(substr($rest, 1), '0') || 1 === (int) substr($integer.$kept, -1) % 2)),
            default => throw $this->invalid($field, $value, EtlErrorCode::InvalidNumber, sprintf('The value of field "%s" has more than %d decimal(s).', $field->reference, $decimals), ['decimals' => $decimals]),
        };

        if (!$roundUp) {
            return [$integer, $kept];
        }

        $digits = self::incrementDigits($integer.$kept);
        $integerLength = \strlen($digits) - $decimals;

        return [ltrim(substr($digits, 0, $integerLength), '0') ?: '0', $decimals > 0 ? substr($digits, $integerLength) : ''];
    }

    private function toInt(mixed $value, bool $negative, string $digits, FieldMetadata $field): int
    {
        $digits = ltrim($digits, '0') ?: '0';

        if (!self::fitsInt($digits)) {
            throw $this->invalid($field, $value, EtlErrorCode::InvalidNumber, sprintf('The value of field "%s" is too large for an integer.', $field->reference));
        }

        return (int) (($negative ? '-' : '').$digits);
    }

    private function invalidNumber(FieldMetadata $field, mixed $value, string $expected): InvalidFieldValueException
    {
        return $this->invalid($field, $value, EtlErrorCode::InvalidNumber, sprintf('The value of field "%s" is not a valid number: expected %s.', $field->reference, $expected), ['expected' => $expected]);
    }

    /**
     * Moves the decimal point by the given number of positions (positive: to the right).
     *
     * @return array{string, string}
     */
    private static function shift(string $integer, string $fraction, int $positions): array
    {
        if (0 === $positions) {
            return [$integer, $fraction];
        }

        $digits = $integer.$fraction;
        $point = \strlen($integer) + $positions;

        if ($point < 0) {
            $digits = str_repeat('0', -$point).$digits;
            $point = 0;
        }

        if ($point > \strlen($digits)) {
            $digits = str_pad($digits, $point, '0');
        }

        return [ltrim(substr($digits, 0, $point), '0') ?: '0', substr($digits, $point)];
    }

    private static function incrementDigits(string $digits): string
    {
        for ($index = \strlen($digits) - 1; $index >= 0; --$index) {
            if ('9' !== $digits[$index]) {
                $digits[$index] = (string) ((int) $digits[$index] + 1);

                return $digits;
            }

            $digits[$index] = '0';
        }

        return '1'.$digits;
    }

    private static function fitsInt(string $digits): bool
    {
        $length = \strlen($digits);
        $maxLength = \strlen(self::INT_MAX_DIGITS);

        return $length < $maxLength || ($length === $maxLength && strcmp($digits, self::INT_MAX_DIGITS) <= 0);
    }
}
