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
 * Parses a date, a date-time or a time from the most common sources.
 *
 * Accepted values:
 * - strings, tried against each of the "formats" in order (PHP date formats, with or without a time part, e.g.
 *   "d/m/Y", "d/m/Y H:i", "d/m/Y H:i:s", "Y-m-d\TH:i:sP", "Ymd", "d.m.y", "j F Y"...). The parts missing from a format
 *   are reset (no current time leaking in). "replacements" is applied first, case-insensitively (e.g. localized month
 *   names: {"janvier": "January"}). "native_fallback" finally tries PHP's free-form parser (e.g. "next monday");
 * - integers and floats, read as strings (e.g. 20240115 with "Ymd"), or as spreadsheet serial numbers when
 *   "spreadsheet_serial" is "1900" (Excel default) or "1904" (old Mac workbooks), the fraction being the time of day;
 * - DateTimeInterface instances, used as is.
 *
 * Values are cleaned first: invalid UTF-8 bytes, Unicode spaces and typographic dashes, repeated spaces, spaces around
 * the separators between digits ("15 / 01 / 2024").
 *
 * "timezone" applies to the values without an explicit offset; "output_timezone" converts the result. "time" then
 * forces the time: "keep", "start_of_day", "end_of_day", "noon" or "HH:MM[:SS]". With "strict" (default), overflowing
 * dates such as 31/02 are rejected. "min" / "max" bound the result (any date understood by PHP, e.g. "1900-01-01" or
 * "+10 years"). "output": "datetime" (DateTimeImmutable), "string" (formatted with "output_format") or "timestamp".
 *
 * Null and empty values are returned as null.
 */
final class DateTransformer implements FieldTransformerInterface
{
    use TransformerTrait;

    public const NAME = 'date';

    public function name(): string
    {
        return self::NAME;
    }

    public function optionsSchema(): OptionsSchema
    {
        $nativeDate = static function (mixed $value): ?string {
            if (null === $value) {
                return null;
            }

            try {
                new \DateTimeImmutable((string) (\is_string($value) ? $value : ''));
            } catch (\Exception) {
                return sprintf('The date "%s" is not understood.', \is_string($value) ? $value : get_debug_type($value));
            }

            return null;
        };

        return new OptionsSchema(
            new OptionDefinition('formats', OptionType::List, default: [], itemType: OptionType::String),
            new OptionDefinition('timezone', OptionType::String, default: 'UTC', validator: self::timezoneValidator()),
            new OptionDefinition('output_timezone', OptionType::String, nullable: true, validator: self::timezoneValidator()),
            new OptionDefinition('time', OptionType::String, default: 'keep', validator: static fn (mixed $value): ?string => \is_string($value) && null !== self::parseTime($value)
                ? null
                : 'The time must be "keep", "start_of_day", "end_of_day", "noon" or "HH:MM[:SS]".'),
            new OptionDefinition('strict', OptionType::Bool, default: true),
            new OptionDefinition('replacements', OptionType::Map, default: [], itemType: OptionType::String),
            new OptionDefinition('native_fallback', OptionType::Bool, default: false),
            new OptionDefinition('spreadsheet_serial', OptionType::String, nullable: true, allowedValues: ['1900', '1904']),
            new OptionDefinition('min', OptionType::String, nullable: true, validator: $nativeDate),
            new OptionDefinition('max', OptionType::String, nullable: true, validator: $nativeDate),
            new OptionDefinition('output', OptionType::String, default: 'datetime', allowedValues: ['datetime', 'string', 'timestamp']),
            new OptionDefinition('output_format', OptionType::String, default: \DateTimeInterface::ATOM),
        );
    }

    public function transform(mixed $value, array $options, FieldMetadata $field, ContextInterface $context): mixed
    {
        if (null === $value) {
            return null;
        }

        $timezone = new \DateTimeZone(self::stringOption($options, 'timezone'));
        $date = $this->parse($value, $options, $timezone, $field);

        if (null === $date) {
            return null;
        }

        $outputTimezone = self::nullableStringOption($options, 'output_timezone');

        if (null !== $outputTimezone) {
            $date = $date->setTimezone(new \DateTimeZone($outputTimezone));
        }

        $time = self::parseTime(self::stringOption($options, 'time'));

        if (\is_array($time)) {
            $date = $date->setTime(...$time);
        }

        $this->checkBounds($value, $date, $options, $timezone, $field);

        return match (self::stringOption($options, 'output')) {
            'string' => $date->format(self::stringOption($options, 'output_format')),
            'timestamp' => $date->getTimestamp(),
            default => $date,
        };
    }

    /**
     * @param array<string, mixed> $options
     */
    private function parse(mixed $value, array $options, \DateTimeZone $timezone, FieldMetadata $field): ?\DateTimeImmutable
    {
        if ($value instanceof \DateTimeInterface) {
            return \DateTimeImmutable::createFromInterface($value);
        }

        $serialSystem = self::nullableStringOption($options, 'spreadsheet_serial');

        if (null !== $serialSystem && (\is_int($value) || \is_float($value))) {
            return $this->fromSerial($value, $value, $serialSystem, $timezone, $field);
        }

        $string = $this->stringify($value, $field);

        if (!StringHelper::isUtf8($string)) {
            $string = StringHelper::stripInvalidUtf8($string);
        }

        // Dirty values: Unicode spaces, typographic dashes, repeated spaces
        $string = trim(preg_replace('/\s+/', ' ', StringHelper::normalizePunctuation(StringHelper::normalizeSpaces($string))) ?? $string);
        // "15 / 01 / 2024" gives "15/01/2024"
        $string = preg_replace('/(?<=\d) ?([\/.\-]) ?(?=\d)/', '$1', $string) ?? $string;

        if ('' === $string) {
            return null;
        }

        $replacements = self::mapOption($options, 'replacements');

        if ([] !== $replacements) {
            $string = str_ireplace(array_map('strval', array_keys($replacements)), array_map(static fn (mixed $target): string => \is_string($target) ? $target : '', array_values($replacements)), $string);
        }

        $formats = self::stringListOption($options, 'formats');
        $strict = self::boolOption($options, 'strict');

        foreach ($formats as $format) {
            $date = \DateTimeImmutable::createFromFormat(str_starts_with($format, '!') ? $format : '!'.$format, $string, $timezone);

            if (false !== $date && (!$strict || !self::hasParsingWarnings())) {
                return $date;
            }
        }

        if (null !== $serialSystem && 1 === preg_match('/^\d+([.,]\d+)?$/', $string)) {
            return $this->fromSerial($value, (float) str_replace(',', '.', $string), $serialSystem, $timezone, $field);
        }

        if (self::boolOption($options, 'native_fallback')) {
            try {
                return new \DateTimeImmutable($string, $timezone);
            } catch (\Exception) {
                // Reported below as an invalid date
            }
        }

        throw $this->invalid($field, $value, EtlErrorCode::InvalidDate, sprintf('The value "%s" of field "%s" is not a valid date.', $string, $field->reference), ['expected' => implode(' | ', $formats)]);
    }

    private function fromSerial(mixed $value, int|float $serial, string $system, \DateTimeZone $timezone, FieldMetadata $field): \DateTimeImmutable
    {
        $days = (int) floor($serial);

        // In the 1900 system, the serial 60 is the 29th of February 1900, which never existed (Lotus 1-2-3 legacy)
        if ($serial < 1 || ('1900' === $system && 60 === $days)) {
            throw $this->invalid($field, $value, EtlErrorCode::InvalidDate, sprintf('The value of field "%s" is not a valid spreadsheet date.', $field->reference), ['expected' => 'spreadsheet serial ('.$system.')']);
        }

        $base = match (true) {
            '1904' === $system => '1904-01-01',
            $days < 60 => '1899-12-31',
            default => '1899-12-30',
        };
        $seconds = (int) round(($serial - $days) * 86400);

        return (new \DateTimeImmutable($base, $timezone))->modify(sprintf('+%d days +%d seconds', $days, $seconds));
    }

    /**
     * @param array<string, mixed> $options
     */
    private function checkBounds(mixed $value, \DateTimeImmutable $date, array $options, \DateTimeZone $timezone, FieldMetadata $field): void
    {
        $min = self::nullableStringOption($options, 'min');
        $max = self::nullableStringOption($options, 'max');

        if (null !== $min && $date < new \DateTimeImmutable($min, $timezone)) {
            throw $this->outOfBounds($field, $value, sprintf('The date of field "%s" must not be before %s.', $field->reference, $min), ['min' => $min]);
        }

        if (null !== $max && $date > new \DateTimeImmutable($max, $timezone)) {
            throw $this->outOfBounds($field, $value, sprintf('The date of field "%s" must not be after %s.', $field->reference, $max), ['max' => $max]);
        }
    }

    /**
     * @param array<string, scalar|null> $details
     */
    private function outOfBounds(FieldMetadata $field, mixed $value, string $message, array $details): InvalidFieldValueException
    {
        return $this->invalid($field, $value, EtlErrorCode::InvalidDate, $message, $details);
    }

    /**
     * @return array{int, int, int}|false|null the time to set, false to keep the time, null when the option is invalid
     */
    private static function parseTime(string $time): array|false|null
    {
        return match ($time) {
            'keep' => false,
            'start_of_day' => [0, 0, 0],
            'end_of_day' => [23, 59, 59],
            'noon' => [12, 0, 0],
            default => 1 === preg_match('/^([01]\d|2[0-3]):([0-5]\d)(?::([0-5]\d))?$/', $time, $matches)
                ? [(int) $matches[1], (int) $matches[2], (int) ($matches[3] ?? 0)]
                : null,
        };
    }

    private static function hasParsingWarnings(): bool
    {
        $errors = \DateTimeImmutable::getLastErrors();

        return false !== $errors && ($errors['warning_count'] > 0 || $errors['error_count'] > 0);
    }
}
