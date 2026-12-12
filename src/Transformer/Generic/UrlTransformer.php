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
 * Cleans and validates URLs, e.g. "www.example.com/page" → "https://www.example.com/page".
 *
 * - "default_scheme": scheme added to a value without one (null to require it);
 * - "schemes": accepted schemes;
 * - "lowercase_host" (default) lower-cases the scheme and the host, never the path;
 * - "on_invalid": "error" (default), "null" or "pass" (the cleaned value is returned unchanged).
 *
 * Internationalized domains are validated through their ASCII form when ext-intl is loaded. Null and empty values are
 * returned as null.
 */
final class UrlTransformer implements FieldTransformerInterface
{
    use TransformerTrait;

    public const NAME = 'url';

    public function name(): string
    {
        return self::NAME;
    }

    public function optionsSchema(): OptionsSchema
    {
        return new OptionsSchema(
            new OptionDefinition('default_scheme', OptionType::String, default: 'https', nullable: true),
            new OptionDefinition('schemes', OptionType::List, default: ['http', 'https'], itemType: OptionType::String),
            new OptionDefinition('lowercase_host', OptionType::Bool, default: true),
            new OptionDefinition('on_invalid', OptionType::String, default: 'error', allowedValues: ['error', 'null', 'pass']),
        );
    }

    public function transform(mixed $value, array $options, FieldMetadata $field, ContextInterface $context): mixed
    {
        if (null === $value) {
            return null;
        }

        $url = trim(StringHelper::normalizeSpaces($this->stringify($value, $field)), " \t\"'<>");

        if ('' === $url) {
            return null;
        }

        $defaultScheme = self::nullableStringOption($options, 'default_scheme');

        if (null !== $defaultScheme && 1 !== preg_match('#^[a-z][a-z0-9+.\-]*://#i', $url)) {
            $url = $defaultScheme.'://'.ltrim($url, '/');
        }

        $parts = parse_url($url);
        $scheme = \is_array($parts) ? strtolower($parts['scheme'] ?? '') : '';
        $host = \is_array($parts) ? ($parts['host'] ?? '') : '';
        $schemes = array_map('strtolower', self::stringListOption($options, 'schemes'));

        if ('' === $host || ([] !== $schemes && !\in_array($scheme, $schemes, true)) || !$this->isValid($url, $host)) {
            return match (self::stringOption($options, 'on_invalid')) {
                'null' => null,
                'pass' => $url,
                default => throw $this->invalid($field, $value, EtlErrorCode::InvalidUrl, sprintf('The value of field "%s" is not a valid URL.', $field->reference), ['expected' => 'a valid URL']),
            };
        }

        if (self::boolOption($options, 'lowercase_host')) {
            $url = $scheme.substr($url, \strlen($scheme), 3).StringHelper::lower($host).substr($url, \strlen($scheme) + 3 + \strlen($host));
        }

        return $url;
    }

    private function isValid(string $url, string $host): bool
    {
        if (1 === preg_match('/[^\x00-\x7F]/', $host)) {
            if (!\function_exists('idn_to_ascii')) {
                return 1 === preg_match('/^[^\s\/:?#]+$/u', $host);
            }

            $ascii = idn_to_ascii($host, \IDNA_DEFAULT, \INTL_IDNA_VARIANT_UTS46);

            if (false === $ascii) {
                return false;
            }

            $url = str_replace($host, $ascii, $url);
        }

        return false !== filter_var($url, \FILTER_VALIDATE_URL);
    }
}
