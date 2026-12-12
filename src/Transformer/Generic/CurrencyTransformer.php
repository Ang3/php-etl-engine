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
 * Normalizes a currency to its ISO 4217 code: "eur", "€", "Euros" → "EUR".
 *
 * Accepted values: three-letter codes, the "symbols" (€, £, ¥, $... by default; "$" is read as USD unless configured
 * otherwise) and the "aliases" (e.g. {"euro": "EUR", "euros": "EUR"}, by default the euro, the dollar and the pound).
 *
 * - "currencies": accepted codes (all the three-letter codes by default);
 * - "on_invalid": "error" (default), "null" or "pass" (the value is returned unchanged).
 *
 * Null and empty values are returned as null.
 */
final class CurrencyTransformer implements FieldTransformerInterface
{
    use GenericTransformerTrait;

    public const NAME = 'currency';

    public const SYMBOLS = ['€' => 'EUR', '£' => 'GBP', '¥' => 'JPY', '$' => 'USD', '₹' => 'INR', '₽' => 'RUB', '₩' => 'KRW', '₺' => 'TRY', '₪' => 'ILS', '₫' => 'VND', '₦' => 'NGN', '₱' => 'PHP', '฿' => 'THB', '₴' => 'UAH', 'CHF' => 'CHF', 'FCFA' => 'XOF', 'CFP' => 'XPF'];

    public const ALIASES = ['euro' => 'EUR', 'euros' => 'EUR', 'dollar' => 'USD', 'dollars' => 'USD', 'us dollar' => 'USD', 'pound' => 'GBP', 'pounds' => 'GBP', 'livre sterling' => 'GBP', 'yen' => 'JPY', 'franc suisse' => 'CHF', 'swiss franc' => 'CHF'];

    public function name(): string
    {
        return self::NAME;
    }

    public function optionsSchema(): OptionsSchema
    {
        return new OptionsSchema(
            new OptionDefinition('symbols', OptionType::Map, default: self::SYMBOLS, itemType: OptionType::String),
            new OptionDefinition('aliases', OptionType::Map, default: self::ALIASES, itemType: OptionType::String),
            new OptionDefinition('currencies', OptionType::List, default: [], itemType: OptionType::String),
            new OptionDefinition('on_invalid', OptionType::String, default: 'error', allowedValues: ['error', 'null', 'pass']),
        );
    }

    public function transform(mixed $value, array $options, FieldMetadata $field, ContextInterface $context): mixed
    {
        if (null === $value) {
            return null;
        }

        $raw = trim(preg_replace('/\s+/u', ' ', StringHelper::normalizeSpaces($this->stringify($value, $field))) ?? '');

        if ('' === $raw) {
            return null;
        }

        $code = $this->resolve($raw, $options);
        $currencies = array_map('strtoupper', self::stringListOption($options, 'currencies'));

        if (null === $code || ([] !== $currencies && !\in_array($code, $currencies, true))) {
            return match (self::stringOption($options, 'on_invalid')) {
                'null' => null,
                'pass' => $value,
                default => throw $this->invalid($field, $value, EtlErrorCode::InvalidCurrency, sprintf('The value of field "%s" is not a known or accepted currency.', $field->reference), ['expected' => 'a currency']),
            };
        }

        return $code;
    }

    /**
     * @param array<string, mixed> $options
     */
    private function resolve(string $raw, array $options): ?string
    {
        foreach (self::mapOption($options, 'symbols') as $symbol => $code) {
            if ((string) $symbol === $raw && \is_string($code)) {
                return strtoupper($code);
            }
        }

        $key = StringHelper::lower(StringHelper::removeAccents($raw));

        foreach (self::mapOption($options, 'aliases') as $alias => $code) {
            if (StringHelper::lower(StringHelper::removeAccents((string) $alias)) === $key && \is_string($code)) {
                return strtoupper($code);
            }
        }

        return 1 === preg_match('/^[a-z]{3}$/', $key) ? strtoupper($key) : null;
    }
}
