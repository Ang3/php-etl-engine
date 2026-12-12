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
 * Normalizes a country to its ISO 3166-1 code.
 *
 * Accepted values: alpha-2 codes ("FR"), alpha-3 codes ("FRA"), the "aliases" (e.g. {"Hexagone": "FR"}) and, when
 * ext-intl is loaded, the country names in the "locales" ("France", "Allemagne", "Germany"...). The comparison ignores
 * the case, the accents and the spacing.
 *
 * - "output": "alpha2" (default) or "alpha3";
 * - "countries": accepted countries, as alpha-2 codes (all by default);
 * - "on_invalid": "error" (default), "null" or "pass" (the value is returned unchanged).
 *
 * Null and empty values are returned as null.
 */
final class CountryTransformer implements FieldTransformerInterface
{
    use GenericTransformerTrait;

    public const NAME = 'country';

    /**
     * ISO 3166-1 alpha-2 codes and their alpha-3 equivalent.
     */
    public const ALPHA3 = [
        'AD' => 'AND', 'AE' => 'ARE', 'AF' => 'AFG', 'AG' => 'ATG', 'AI' => 'AIA', 'AL' => 'ALB', 'AM' => 'ARM', 'AO' => 'AGO',
        'AQ' => 'ATA', 'AR' => 'ARG', 'AS' => 'ASM', 'AT' => 'AUT', 'AU' => 'AUS', 'AW' => 'ABW', 'AX' => 'ALA', 'AZ' => 'AZE',
        'BA' => 'BIH', 'BB' => 'BRB', 'BD' => 'BGD', 'BE' => 'BEL', 'BF' => 'BFA', 'BG' => 'BGR', 'BH' => 'BHR', 'BI' => 'BDI',
        'BJ' => 'BEN', 'BL' => 'BLM', 'BM' => 'BMU', 'BN' => 'BRN', 'BO' => 'BOL', 'BQ' => 'BES', 'BR' => 'BRA', 'BS' => 'BHS',
        'BT' => 'BTN', 'BV' => 'BVT', 'BW' => 'BWA', 'BY' => 'BLR', 'BZ' => 'BLZ', 'CA' => 'CAN', 'CC' => 'CCK', 'CD' => 'COD',
        'CF' => 'CAF', 'CG' => 'COG', 'CH' => 'CHE', 'CI' => 'CIV', 'CK' => 'COK', 'CL' => 'CHL', 'CM' => 'CMR', 'CN' => 'CHN',
        'CO' => 'COL', 'CR' => 'CRI', 'CU' => 'CUB', 'CV' => 'CPV', 'CW' => 'CUW', 'CX' => 'CXR', 'CY' => 'CYP', 'CZ' => 'CZE',
        'DE' => 'DEU', 'DJ' => 'DJI', 'DK' => 'DNK', 'DM' => 'DMA', 'DO' => 'DOM', 'DZ' => 'DZA', 'EC' => 'ECU', 'EE' => 'EST',
        'EG' => 'EGY', 'EH' => 'ESH', 'ER' => 'ERI', 'ES' => 'ESP', 'ET' => 'ETH', 'FI' => 'FIN', 'FJ' => 'FJI', 'FK' => 'FLK',
        'FM' => 'FSM', 'FO' => 'FRO', 'FR' => 'FRA', 'GA' => 'GAB', 'GB' => 'GBR', 'GD' => 'GRD', 'GE' => 'GEO', 'GF' => 'GUF',
        'GG' => 'GGY', 'GH' => 'GHA', 'GI' => 'GIB', 'GL' => 'GRL', 'GM' => 'GMB', 'GN' => 'GIN', 'GP' => 'GLP', 'GQ' => 'GNQ',
        'GR' => 'GRC', 'GS' => 'SGS', 'GT' => 'GTM', 'GU' => 'GUM', 'GW' => 'GNB', 'GY' => 'GUY', 'HK' => 'HKG', 'HM' => 'HMD',
        'HN' => 'HND', 'HR' => 'HRV', 'HT' => 'HTI', 'HU' => 'HUN', 'ID' => 'IDN', 'IE' => 'IRL', 'IL' => 'ISR', 'IM' => 'IMN',
        'IN' => 'IND', 'IO' => 'IOT', 'IQ' => 'IRQ', 'IR' => 'IRN', 'IS' => 'ISL', 'IT' => 'ITA', 'JE' => 'JEY', 'JM' => 'JAM',
        'JO' => 'JOR', 'JP' => 'JPN', 'KE' => 'KEN', 'KG' => 'KGZ', 'KH' => 'KHM', 'KI' => 'KIR', 'KM' => 'COM', 'KN' => 'KNA',
        'KP' => 'PRK', 'KR' => 'KOR', 'KW' => 'KWT', 'KY' => 'CYM', 'KZ' => 'KAZ', 'LA' => 'LAO', 'LB' => 'LBN', 'LC' => 'LCA',
        'LI' => 'LIE', 'LK' => 'LKA', 'LR' => 'LBR', 'LS' => 'LSO', 'LT' => 'LTU', 'LU' => 'LUX', 'LV' => 'LVA', 'LY' => 'LBY',
        'MA' => 'MAR', 'MC' => 'MCO', 'MD' => 'MDA', 'ME' => 'MNE', 'MF' => 'MAF', 'MG' => 'MDG', 'MH' => 'MHL', 'MK' => 'MKD',
        'ML' => 'MLI', 'MM' => 'MMR', 'MN' => 'MNG', 'MO' => 'MAC', 'MP' => 'MNP', 'MQ' => 'MTQ', 'MR' => 'MRT', 'MS' => 'MSR',
        'MT' => 'MLT', 'MU' => 'MUS', 'MV' => 'MDV', 'MW' => 'MWI', 'MX' => 'MEX', 'MY' => 'MYS', 'MZ' => 'MOZ', 'NA' => 'NAM',
        'NC' => 'NCL', 'NE' => 'NER', 'NF' => 'NFK', 'NG' => 'NGA', 'NI' => 'NIC', 'NL' => 'NLD', 'NO' => 'NOR', 'NP' => 'NPL',
        'NR' => 'NRU', 'NU' => 'NIU', 'NZ' => 'NZL', 'OM' => 'OMN', 'PA' => 'PAN', 'PE' => 'PER', 'PF' => 'PYF', 'PG' => 'PNG',
        'PH' => 'PHL', 'PK' => 'PAK', 'PL' => 'POL', 'PM' => 'SPM', 'PN' => 'PCN', 'PR' => 'PRI', 'PS' => 'PSE', 'PT' => 'PRT',
        'PW' => 'PLW', 'PY' => 'PRY', 'QA' => 'QAT', 'RE' => 'REU', 'RO' => 'ROU', 'RS' => 'SRB', 'RU' => 'RUS', 'RW' => 'RWA',
        'SA' => 'SAU', 'SB' => 'SLB', 'SC' => 'SYC', 'SD' => 'SDN', 'SE' => 'SWE', 'SG' => 'SGP', 'SH' => 'SHN', 'SI' => 'SVN',
        'SJ' => 'SJM', 'SK' => 'SVK', 'SL' => 'SLE', 'SM' => 'SMR', 'SN' => 'SEN', 'SO' => 'SOM', 'SR' => 'SUR', 'SS' => 'SSD',
        'ST' => 'STP', 'SV' => 'SLV', 'SX' => 'SXM', 'SY' => 'SYR', 'SZ' => 'SWZ', 'TC' => 'TCA', 'TD' => 'TCD', 'TF' => 'ATF',
        'TG' => 'TGO', 'TH' => 'THA', 'TJ' => 'TJK', 'TK' => 'TKL', 'TL' => 'TLS', 'TM' => 'TKM', 'TN' => 'TUN', 'TO' => 'TON',
        'TR' => 'TUR', 'TT' => 'TTO', 'TV' => 'TUV', 'TW' => 'TWN', 'TZ' => 'TZA', 'UA' => 'UKR', 'UG' => 'UGA', 'UM' => 'UMI',
        'US' => 'USA', 'UY' => 'URY', 'UZ' => 'UZB', 'VA' => 'VAT', 'VC' => 'VCT', 'VE' => 'VEN', 'VG' => 'VGB', 'VI' => 'VIR',
        'VN' => 'VNM', 'VU' => 'VUT', 'WF' => 'WLF', 'WS' => 'WSM', 'YE' => 'YEM', 'YT' => 'MYT', 'ZA' => 'ZAF', 'ZM' => 'ZMB',
        'ZW' => 'ZWE',
    ];

    /**
     * Country names by normalized name, per set of locales.
     *
     * @var array<string, array<string, string>>
     */
    private array $namesByLocales = [];

    public function name(): string
    {
        return self::NAME;
    }

    public function optionsSchema(): OptionsSchema
    {
        return new OptionsSchema(
            new OptionDefinition('output', OptionType::String, default: 'alpha2', allowedValues: ['alpha2', 'alpha3']),
            new OptionDefinition('locales', OptionType::List, default: ['en', 'fr'], itemType: OptionType::String),
            new OptionDefinition('aliases', OptionType::Map, default: [], itemType: OptionType::String),
            new OptionDefinition('countries', OptionType::List, default: [], itemType: OptionType::String),
            new OptionDefinition('on_invalid', OptionType::String, default: 'error', allowedValues: ['error', 'null', 'pass']),
        );
    }

    public function transform(mixed $value, array $options, FieldMetadata $field, ContextInterface $context): mixed
    {
        if (null === $value) {
            return null;
        }

        $key = self::key($this->stringify($value, $field));

        if ('' === $key) {
            return null;
        }

        $code = $this->resolve($key, $options);
        $countries = array_map('strtoupper', self::stringListOption($options, 'countries'));

        if (null === $code || ([] !== $countries && !\in_array($code, $countries, true))) {
            return match (self::stringOption($options, 'on_invalid')) {
                'null' => null,
                'pass' => $value,
                default => throw $this->invalid($field, $value, EtlErrorCode::InvalidCountry, sprintf('The value of field "%s" is not a known or accepted country.', $field->reference), ['expected' => 'a country']),
            };
        }

        return 'alpha3' === self::stringOption($options, 'output') ? self::ALPHA3[$code] : $code;
    }

    /**
     * @param array<string, mixed> $options
     */
    private function resolve(string $key, array $options): ?string
    {
        foreach (self::mapOption($options, 'aliases') as $alias => $code) {
            if (\is_string($code) && self::key((string) $alias) === $key) {
                return isset(self::ALPHA3[strtoupper($code)]) ? strtoupper($code) : null;
            }
        }

        $upper = strtoupper($key);

        if (isset(self::ALPHA3[$upper])) {
            return $upper;
        }

        $alpha2 = array_search($upper, self::ALPHA3, true);

        if (\is_string($alpha2)) {
            return $alpha2;
        }

        return $this->names(self::stringListOption($options, 'locales'))[$key] ?? null;
    }

    /**
     * Normalized country names of the locales, computed once per set of locales (needs ext-intl).
     *
     * @param list<string> $locales
     *
     * @return array<string, string>
     */
    private function names(array $locales): array
    {
        $cacheKey = implode(',', $locales);

        if (isset($this->namesByLocales[$cacheKey])) {
            return $this->namesByLocales[$cacheKey];
        }

        $names = [];

        if (class_exists(\Locale::class)) {
            foreach ($locales as $locale) {
                foreach (array_keys(self::ALPHA3) as $code) {
                    $name = \Locale::getDisplayRegion('-'.$code, $locale);

                    if (\is_string($name) && '' !== $name && $name !== $code) {
                        $names[self::key($name)] ??= $code;
                    }
                }
            }
        }

        return $this->namesByLocales[$cacheKey] = $names;
    }

    private static function key(string $value): string
    {
        $value = StringHelper::removeAccents(StringHelper::normalizePunctuation(StringHelper::normalizeSpaces($value)));

        return StringHelper::lower(trim(preg_replace('/[\s\-\']+/u', ' ', $value) ?? $value));
    }
}
