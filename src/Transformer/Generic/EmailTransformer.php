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
 * Cleans and validates email addresses.
 *
 * Dirty values are cleaned first: Unicode spaces and invisible characters, "mailto:" prefixes, display names
 * ("John Doe <john@example.com>"), surrounding brackets, quotes and punctuation. The validation relies on PHP's
 * filter (no DNS lookup: a network call per row has no place in an ETL); internationalized domains are checked
 * through their ASCII form when ext-intl is loaded.
 *
 * - "lowercase": "all" (default), "domain" (the local part is kept) or "none";
 * - "multiple": what to do with several addresses in a value (e.g. "a@x.com; b@y.com"): "error" (default), "first" or
 *   "list" (returns a list); "separators" lists the accepted separators;
 * - "on_invalid": "error" (default), "null" or "pass" (the cleaned value is returned unchanged).
 *
 * Null and empty values are returned as null.
 */
final class EmailTransformer implements FieldTransformerInterface
{
    use TransformerTrait;

    public const NAME = 'email';

    public function name(): string
    {
        return self::NAME;
    }

    public function optionsSchema(): OptionsSchema
    {
        return new OptionsSchema(
            new OptionDefinition('lowercase', OptionType::String, default: 'all', allowedValues: ['all', 'domain', 'none']),
            new OptionDefinition('allow_unicode', OptionType::Bool, default: true),
            new OptionDefinition('multiple', OptionType::String, default: 'error', allowedValues: ['error', 'first', 'list']),
            new OptionDefinition('separators', OptionType::List, default: [';', ',', ' ', '|'], itemType: OptionType::String),
            new OptionDefinition('on_invalid', OptionType::String, default: 'error', allowedValues: ['error', 'null', 'pass']),
        );
    }

    public function transform(mixed $value, array $options, FieldMetadata $field, ContextInterface $context): mixed
    {
        if (null === $value) {
            return null;
        }

        $string = trim(StringHelper::normalizeSpaces($this->stringify($value, $field)));

        if ('' === $string) {
            return null;
        }

        $addresses = $this->split($string, self::stringListOption($options, 'separators'));

        if ([] === $addresses) {
            return null;
        }

        $multiple = self::stringOption($options, 'multiple');

        if (\count($addresses) > 1 && 'error' === $multiple) {
            return $this->reject($field, $value, $string, $options, 'a single email address');
        }

        if ('first' === $multiple) {
            $addresses = [$addresses[0]];
        }

        $normalized = [];

        foreach ($addresses as $address) {
            $address = $this->normalize($address, self::stringOption($options, 'lowercase'));

            if (!$this->isValid($address, self::boolOption($options, 'allow_unicode'))) {
                return $this->reject($field, $value, $address, $options, 'a valid email address');
            }

            $normalized[] = $address;
        }

        return 'list' === $multiple ? $normalized : $normalized[0];
    }

    /**
     * @param list<string> $separators
     *
     * @return list<string>
     */
    private function split(string $string, array $separators): array
    {
        // Display names ("John Doe <john@example.com>"): the addresses are the bracketed parts
        if (preg_match_all('/<([^<>]+)>/u', $string, $matches) > 0) {
            $parts = $matches[1];
        } else {
            $separators = array_values(array_filter($separators, static fn (string $separator): bool => '' !== $separator));
            $parts = [] === $separators ? [$string] : (preg_split('/['.preg_quote(implode('', $separators), '/').']+/u', $string) ?: [$string]);
        }

        return array_values(array_filter(array_map([$this, 'clean'], $parts), static fn (string $part): bool => '' !== $part));
    }

    /**
     * Removes the decorations around an address: "mailto:", display name, brackets, quotes, punctuation.
     */
    private function clean(string $address): string
    {
        $address = trim($address);

        if (1 === preg_match('/<([^<>]+)>/u', $address, $matches)) {
            $address = $matches[1];
        }

        $address = preg_replace('/^mailto:/iu', '', trim($address)) ?? $address;

        return trim($address, " \t\"'()[]<>{}.,;:");
    }

    private function normalize(string $address, string $lowercase): string
    {
        $at = strrpos($address, '@');

        if (false === $at || 'none' === $lowercase) {
            return $address;
        }

        $local = substr($address, 0, $at);
        $domain = StringHelper::lower(substr($address, $at + 1));

        return ('all' === $lowercase ? StringHelper::lower($local) : $local).'@'.$domain;
    }

    private function isValid(string $address, bool $allowUnicode): bool
    {
        $at = strrpos($address, '@');

        if (false === $at) {
            return false;
        }

        $domain = substr($address, $at + 1);

        // Internationalized domain: validated through its ASCII form
        if ($allowUnicode && 1 === preg_match('/[^\x00-\x7F]/', $domain) && \function_exists('idn_to_ascii')) {
            $ascii = idn_to_ascii($domain, \IDNA_DEFAULT, \INTL_IDNA_VARIANT_UTS46);

            if (false === $ascii) {
                return false;
            }

            $address = substr($address, 0, $at).'@'.$ascii;
        }

        return false !== filter_var($address, \FILTER_VALIDATE_EMAIL, $allowUnicode ? \FILTER_FLAG_EMAIL_UNICODE : 0);
    }

    /**
     * @param array<string, mixed> $options
     */
    private function reject(FieldMetadata $field, mixed $value, string $cleaned, array $options, string $expected): mixed
    {
        return match (self::stringOption($options, 'on_invalid')) {
            'null' => null,
            'pass' => $cleaned,
            default => throw $this->invalid($field, $value, EtlErrorCode::InvalidEmail, sprintf('The value of field "%s" is not %s.', $field->reference, $expected), ['expected' => $expected]),
        };
    }
}
