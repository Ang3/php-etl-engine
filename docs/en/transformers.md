# Generic transformers reference

> 🇫🇷 [Version française](../fr/transformers.md) · [← Cookbook](index.md)

The library ships generic, dependency-free transformers. `PipelineBuilder` registers them by default; outside the builder,
use `GenericTransformers::registry()` or `GenericTransformers::all()`.

Unless stated otherwise, **a null value is returned unchanged**, and errors are validation errors carrying a specific
code and structured parameters (`transformer`, `value`, `expected`...).

| Name                              | Purpose                                         |
|-----------------------------------|-------------------------------------------------|
| [`clean`](#clean)                 | Clean a text value                              |
| [`case`](#case)                   | Change the case                                 |
| [`default`](#default)             | Replace a missing value                         |
| [`constant`](#constant)           | Fixed value                                     |
| [`map`](#map)                     | Correspondence table                            |
| [`regex_extract`](#regex_extract) | Extract a part with a regular expression        |
| [`regex_replace`](#regex_replace) | Replace with a regular expression               |
| [`number`](#number)               | Parse a number (exact, any notation)            |
| [`boolean`](#boolean)             | Parse a boolean                                 |
| [`date`](#date)                   | Parse a date, a date-time or a time             |
| [`template`](#template)           | Build a text from other values                  |
| [`email`](#email)                 | Clean and validate email addresses              |
| [`iban`](#iban)                   | Clean and validate an IBAN                      |
| [`bic`](#bic)                     | Clean and validate a BIC                        |
| [`url`](#url)                     | Clean and validate a URL                        |
| [`uuid`](#uuid)                   | Clean and validate a UUID                       |
| [`country`](#country)             | ISO 3166-1 country code                         |
| [`currency`](#currency)           | ISO 4217 currency code                          |
| [`split`](#split)                 | Split a text into parts                         |
| [`coalesce`](#coalesce)           | First filled value among several                |
| [`truncate`](#truncate)           | Limit the length of a text                      |
| [`pad`](#pad)                     | Pad a value to a minimum length                 |
| [`replace`](#replace)             | Replace substrings                              |
| [`ascii`](#ascii)                 | Transliterate to ASCII                          |
| [`keep_characters`](#keep_characters) | Keep only digits, letters...                |
| [`json`](#json)                   | Decode or encode JSON                           |
| [`hash`](#hash)                   | Hash a value                                    |

---

## clean

Converts scalars and `Stringable` objects to strings, then cleans them.

| Option                       | Type         | Default            | Description                                                              |
|------------------------------|--------------|--------------------|--------------------------------------------------------------------------|
| `invalid_utf8`               | string       | `convert`          | Value which is not valid UTF-8: `convert` (from `source_encoding`), `strip` (invalid bytes removed) or `keep`. |
| `source_encoding`            | string       | `Windows-1252`     | Encoding of the invalid values to convert.                               |
| `trim`                       | bool         | `true`             | Trim the value.                                                          |
| `characters`                 | string       | `" \t\n\r\0\x0B"`  | Characters trimmed.                                                      |
| `unicode_spaces`             | bool         | `true`             | Replace Unicode spaces (no-break, narrow, thin...) by regular ones and remove the invisible characters (zero width, BOM, soft hyphen). |
| `normalize_punctuation`      | bool         | `false`            | Replace typographic quotes, dashes, minus signs and ellipses by plain ones. |
| `remove_control_characters`  | bool         | `false`            | Remove control characters (tabs and line breaks are kept).               |
| `remove_line_breaks`         | bool         | `false`            | Replace line breaks by spaces.                                           |
| `collapse_whitespace`        | bool         | `false`            | Replace any sequence of whitespace by one space.                         |
| `strip_leading_apostrophe`   | bool         | `false`            | Remove the apostrophe spreadsheets put before values kept as text (`'0123`). |
| `null_values`                | list<string> | `[]`               | Values meaning "no value" (e.g. `["N/A", "NULL", "-"]`), returned as null. |
| `null_values_case_sensitive` | bool         | `false`            | Case-sensitive comparison of the null values.                            |
| `empty_to_null`              | bool         | `true`             | Return null for an empty result.                                         |

Errors: `unsupported_field_value` for arrays and objects.

## case

| Option             | Type   | Default         | Description                                                                         |
|--------------------|--------|-----------------|-------------------------------------------------------------------------------------|
| `mode`             | string | *required*      | `upper`, `lower`, `title`, `sentence` (lower-cased, first letter upper-cased) or `capitalize` (first letter only). |
| `title_delimiters` | string | `" \t-'’"`      | Characters after which a letter is upper-cased in `title` mode.                     |

`"JEAN-PIERRE d'ORMESSON"` in `title` mode gives `"Jean-Pierre D'Ormesson"`. Multibyte-aware when `ext-mbstring` is loaded.

## default

| Option  | Type   | Default    | Description                                                                         |
|---------|--------|------------|-------------------------------------------------------------------------------------|
| `value` | mixed  | *required* | Value returned when the input is missing.                                           |
| `when`  | string | `empty`    | `null` (null only), `empty` (null, `""` or `[]`) or `blank` (empty or whitespace only). |

## constant

| Option  | Type  | Default    | Description                            |
|---------|-------|------------|----------------------------------------|
| `value` | mixed | *required* | Value always returned, whatever the input. |

Typical use: a value missing from the source (a currency, a payment method...).

## map

| Option           | Type   | Default    | Description                                                                 |
|------------------|--------|------------|-----------------------------------------------------------------------------|
| `map`            | map    | *required* | Correspondence table, source value → target value.                          |
| `unknown`        | string | `error`    | Value missing from the table: `error`, `pass` (unchanged), `default` or `null`. |
| `default`        | mixed  | `null`     | Value returned when `unknown` is `default`.                                 |
| `case_sensitive` | bool   | `false`    | Case-sensitive comparison.                                                  |
| `trim`           | bool   | `true`     | Trim the values (and collapse inner spaces) before comparing.               |
| `ignore_accents` | bool   | `false`    | Accent-insensitive comparison (`Detail` matches `Détail`).                  |

Keys are compared as strings. Errors: `unmapped_value`.

## regex_extract

| Option          | Type       | Default    | Description                                                         |
|-----------------|------------|------------|---------------------------------------------------------------------|
| `pattern`       | string     | *required* | Regular expression, validated before processing.                    |
| `group`         | int/string | `0`        | Index or name of the capturing group (0: whole match).              |
| `on_no_match`   | string     | `error`    | `error`, `null` or `pass` (unchanged).                              |
| `trim`          | bool       | `true`     | Trim the extracted value.                                           |
| `empty_to_null` | bool       | `true`     | Return null for an empty extraction.                                |

```php
// "75001 PARIS" → "75001"
new ComponentMetadata('regex_extract', ['pattern' => '/^\s*(\d{5})/', 'group' => 1]),
```

Errors: `pattern_mismatch`.

## regex_replace

| Option        | Type   | Default    | Description                                            |
|---------------|--------|------------|--------------------------------------------------------|
| `pattern`     | string | *required* | Regular expression, validated before processing.       |
| `replacement` | string | `""`       | Replacement, may use `$1`, `${name}`...                |
| `limit`       | int    | `-1`       | Maximum number of replacements (-1: no limit).         |

## number

Parses a number written in any common notation. **Computations are made on the digits, never through floats**:
`"19,99"` with 2 minor units always gives `1999`.

| Option                   | Type         | Default | Description                                                                                       |
|--------------------------|--------------|---------|---------------------------------------------------------------------------------------------------|
| `decimal_separator`      | string       | `.`     | `.`, `,` or `auto` (see below).                                                                   |
| `thousands_separators`   | list<string> | `[]`    | Characters removed from the number, e.g. `[","]` or `["'"]`.                                       |
| `strip_whitespace`       | bool         | `true`  | Remove every space, Unicode ones included (`"1 234"`).                                            |
| `strip_currency_symbols` | bool         | `true`  | Remove €, $, £, ¥...                                                                             |
| `currency_codes`         | list<string> | EUR, USD, GBP... | ISO codes removed before or after the number (`EUR 12`, `12 eur`); `[]` to keep them.   |
| `strip_characters`       | list<string> | `[]`    | Other characters to remove, e.g. `["%"]`.                                                         |
| `allow_leading_plus`     | bool         | `true`  | Accept `+12`.                                                                                     |
| `allow_trailing_minus`   | bool         | `true`  | Accept `12-` (negative).                                                                          |
| `allow_parentheses`      | bool         | `true`  | Accept `(12)` (negative, accounting notation).                                                    |
| `allow_negative`         | bool         | `true`  | Reject negative numbers when false.                                                               |
| `allow_exponent`         | bool         | `false` | Accept `1.5E3`.                                                                                   |
| `input_scale`            | int          | `0`     | Number of implied decimals of the input: with 2, `"1999"` is 19.99.                               |
| `minor_units`            | int\|null    | `null`  | Return an integer in minor units: with 2, `"19,99"` gives `1999`.                                 |
| `precision`              | int\|null    | `null`  | Number of decimals of the result.                                                                 |
| `rounding`               | string       | `error` | When digits must be dropped: `error`, `half_up` (half away from zero), `half_even`, `down` (toward zero), `up` (away from zero). |
| `output`                 | string       | `auto`  | `auto` (integer without decimals, float otherwise), `int`, `float` or `string` (exact decimal string). Ignored with `minor_units`. |
| `min` / `max`            | number\|null | `null`  | Bounds of the parsed value (major units).                                                        |

`auto` decimal separator: when both `.` and `,` are present, the last one is the decimal separator (`1.234,56`); a single
separator occurring several times is a thousands separator (`1.234.567`), occurring once it is the decimal separator
(`12,5` — so `1,234` reads 1.234: prefer an explicit separator when you know it).

Typographic minus signs and dashes (`−12`, `– 12`) are read as minus signs, typographic apostrophes as apostrophes, and a
value which is not valid UTF-8 is read as Windows-1252.

Empty values return null; a value made of decoration only (`EUR`, `€`) is invalid. Errors: `invalid_number` (with
`expected`, `min`, `max` or `decimals` in the parameters).

```php
// "1 234,50 €" → 123450 (cents)
new ComponentMetadata('number', ['decimal_separator' => ',', 'minor_units' => 2]),
// "1999" (cents in the file) → 19.99
new ComponentMetadata('number', ['input_scale' => 2]),
// "2.345" → 2.35
new ComponentMetadata('number', ['precision' => 2, 'rounding' => 'half_up']),
```

## boolean

| Option           | Type         | Default                              | Description                                         |
|------------------|--------------|--------------------------------------|-----------------------------------------------------|
| `true_values`    | list<string> | `["1", "true", "yes", "y", "on"]`    | Values read as true.                                |
| `false_values`   | list<string> | `["0", "false", "no", "n", "off"]`   | Values read as false.                               |
| `case_sensitive` | bool         | `false`                              | Case-sensitive comparison.                          |
| `ignore_accents` | bool         | `false`                              | Accent-insensitive comparison.                      |
| `empty`          | string       | `null`                               | Empty value: `null`, `false` or `error`.            |
| `unknown`        | string       | `error`                              | Unknown value: `error`, `null` or `false`.          |

Booleans are returned unchanged. Errors: `invalid_boolean`.

## date

Parses dates and date-times. Returns a `DateTimeImmutable` by default.

| Option               | Type         | Default    | Description                                                                                         |
|----------------------|--------------|------------|-----------------------------------------------------------------------------------------------------|
| `formats`            | list<string> | `[]`       | PHP date formats tried in order, with or without time: `d/m/Y`, `d/m/Y H:i`, `d/m/Y H:i:s`, `Y-m-d\TH:i:sP`, `Ymd`, `d.m.y`, `j F Y`... |
| `timezone`           | string       | `UTC`      | Timezone of the values without explicit offset.                                                     |
| `output_timezone`    | string\|null | `null`     | Timezone the result is converted to.                                                                |
| `time`               | string       | `keep`     | Force the time: `keep`, `start_of_day`, `end_of_day`, `noon` or `HH:MM[:SS]`.                       |
| `strict`             | bool         | `true`     | Reject overflowing dates (`31/02/2024`, `15/13/2024`).                                              |
| `replacements`       | map          | `{}`       | Case-insensitive replacements applied first, e.g. localized month names `{"janvier": "January"}`.   |
| `native_fallback`    | bool         | `false`    | Finally try PHP's free-form parser (`"2024-01-15 10:00"`, `"next monday"`).                         |
| `spreadsheet_serial` | string\|null | `null`     | Read numbers as spreadsheet serial dates: `1900` (Excel default) or `1904` (old Mac workbooks). The fraction is the time of day. |
| `min` / `max`        | string\|null | `null`     | Bounds, any date understood by PHP (`"1900-01-01"`, `"+10 years"`).                                 |
| `output`             | string       | `datetime` | `datetime` (`DateTimeImmutable`), `string` or `timestamp`.                                          |
| `output_format`      | string       | ATOM       | Format of the `string` output.                                                                      |

Good to know:

- Values are cleaned before parsing: invalid UTF-8 bytes, Unicode spaces and invisible characters, typographic dashes,
  repeated spaces, spaces around the separators between digits (`15 / 01 / 2024`).
- The parts missing from a format are **reset**: `15/01/2024` with `d/m/Y` is `2024-01-15 00:00:00`, never the current time.
- Integers are read as strings (`20240115` with `Ymd`) unless `spreadsheet_serial` is set.
- `DateTimeInterface` values are used as is (useful when a spreadsheet reader already returns dates).
- `time` is applied after the conversion to `output_timezone`.

Empty values return null. Errors: `invalid_date` (with the `expected` formats, `min` or `max` in the parameters).

```php
// "15/01/2024" or "15/01/2024 14:30", Paris time
new ComponentMetadata('date', ['formats' => ['d/m/Y H:i', 'd/m/Y'], 'timezone' => 'Europe/Paris']),
// Excel cell exported as a number: 45306.75 → 2024-01-15 18:00
new ComponentMetadata('date', ['spreadsheet_serial' => '1900']),
```

## template

Builds a text from other values of the row.

| Option                | Type   | Default    | Description                                                                 |
|-----------------------|--------|------------|-----------------------------------------------------------------------------|
| `template`            | string | *required* | E.g. `"{last_name} {first_name}"`, `"Order {reference}"`.                 |
| `missing`             | string | `empty`    | Null or absent placeholder value: `empty`, `keep` (placeholder left) or `error`. |
| `date_format`         | string | `Y-m-d`    | Format of the date values.                                                  |
| `trim`                | bool   | `true`     | Trim the result.                                                            |
| `collapse_whitespace` | bool   | `true`     | Collapse whitespace in the result.                                          |
| `empty_to_null`       | bool   | `true`     | Return null for an empty result.                                            |

A placeholder names any context key: a field processed before (output), else a raw input column — names may contain
spaces or accents (`{Customer number}`). `{@value}` is the value received by the step. Use `{{` and `}}` for literal braces.

Errors: `missing_template_value`, `unsupported_field_value`.

## email

Cleans the decorations (`mailto:`, display name `John Doe <john@example.com>`, brackets, quotes, punctuation, Unicode
spaces) and validates with PHP's filter. No DNS lookup: a network call per row has no place in an ETL.

| Option          | Type         | Default                  | Description                                                              |
|-----------------|--------------|--------------------------|--------------------------------------------------------------------------|
| `lowercase`     | string       | `all`                    | `all`, `domain` (the local part is kept) or `none`.                      |
| `allow_unicode` | bool         | `true`                   | Accept internationalized addresses (domains checked in ASCII with ext-intl). |
| `multiple`      | string       | `error`                  | Several addresses in a value: `error`, `first` or `list` (returns a list). |
| `separators`    | list<string> | `[";", ",", " ", "\|"]`  | Separators between several addresses.                                    |
| `on_invalid`    | string       | `error`                  | `error`, `null` or `pass` (the cleaned value).                           |

Errors: `invalid_email`.

## iban

Cleans (spaces, dashes, dots, `IBAN` prefix, case) and validates (ISO 13616): structure, length of the country (IBAN
registry) and check digits (modulo 97, computed without extension).

| Option       | Type         | Default   | Description                                          |
|--------------|--------------|-----------|------------------------------------------------------|
| `countries`  | list<string> | `[]`      | Accepted countries (all by default).                 |
| `format`     | string       | `compact` | `compact` or `print` (groups of four characters).    |
| `on_invalid` | string       | `error`   | `error`, `null` or `pass` (the cleaned value).       |

Errors: `invalid_iban`, with the `reason` (structure, country, length or check digits) in the parameters.

## bic

Cleans (spaces, `BIC` / `SWIFT` prefix, case) and validates (ISO 9362, 8 or 11 characters).

| Option       | Type         | Default | Description                                                                 |
|--------------|--------------|---------|-----------------------------------------------------------------------------|
| `countries`  | list<string> | `[]`    | Accepted countries.                                                         |
| `length`     | string       | `keep`  | `keep`, `8` (the `XXX` head office branch is removed) or `11` (completed with `XXX`). |
| `on_invalid` | string       | `error` | `error`, `null` or `pass`.                                                  |

Errors: `invalid_bic`.

## url

| Option           | Type         | Default             | Description                                              |
|------------------|--------------|---------------------|----------------------------------------------------------|
| `default_scheme` | string\|null | `https`             | Scheme added to a value without one (null to require it). |
| `schemes`        | list<string> | `["http", "https"]` | Accepted schemes.                                        |
| `lowercase_host` | bool         | `true`              | Lower-case the scheme and the host (never the path).     |
| `on_invalid`     | string       | `error`             | `error`, `null` or `pass`.                               |

Errors: `invalid_url`.

## uuid

Accepts UUIDs with or without dashes, braces or `urn:uuid:` prefix and returns the canonical form.

| Option       | Type      | Default | Description                         |
|--------------|-----------|---------|-------------------------------------|
| `case`       | string    | `lower` | `lower` or `upper`.                 |
| `versions`   | list<int> | `[]`    | Accepted versions (all by default). |
| `on_invalid` | string    | `error` | `error`, `null` or `pass`.          |

Errors: `invalid_uuid`.

## country

Normalizes a country to its ISO 3166-1 code, from an alpha-2 code, an alpha-3 code, an alias or — with ext-intl — its
name in the configured locales (`France`, `Allemagne`, `Germany`...), ignoring case, accents and spacing.

| Option       | Type         | Default        | Description                                    |
|--------------|--------------|----------------|------------------------------------------------|
| `output`     | string       | `alpha2`       | `alpha2` or `alpha3`.                          |
| `locales`    | list<string> | `["en", "fr"]` | Locales of the country names (needs ext-intl). |
| `aliases`    | map          | `{}`           | Other names, e.g. `{"Métropole": "FR"}`.       |
| `countries`  | list<string> | `[]`           | Accepted countries (alpha-2).                  |
| `on_invalid` | string       | `error`        | `error`, `null` or `pass`.                     |

Errors: `invalid_country`.

## currency

Normalizes a currency to its ISO 4217 code, from a code, a symbol (`€`, `£`, `$`...) or an alias (`euros`...).

| Option       | Type         | Default                 | Description                                       |
|--------------|--------------|-------------------------|---------------------------------------------------|
| `symbols`    | map          | €, £, ¥, $ (USD)...     | Symbols and their code (e.g. `{"$": "CAD"}`).     |
| `aliases`    | map          | euro(s), dollar(s)...   | Names and their code.                             |
| `currencies` | list<string> | `[]`                    | Accepted codes.                                   |
| `on_invalid` | string       | `error`                 | `error`, `null` or `pass`.                        |

Errors: `invalid_currency`.

## split

| Option         | Type         | Default            | Description                                                         |
|----------------|--------------|--------------------|---------------------------------------------------------------------|
| `separators`   | list<string> | `[",", ";", "\|"]` | Separators.                                                         |
| `pattern`      | string\|null | `null`             | Regular expression, instead of the separators.                      |
| `trim`         | bool         | `true`             | Trim the parts.                                                     |
| `remove_empty` | bool         | `true`             | Remove the empty parts.                                             |
| `index`        | int\|null    | `null`             | Return one part only (0: first, -1: last; null when missing); else the list. |

## coalesce

Returns the first filled value among the value of the step and other values of the row — e.g. the first phone number
among several columns. Unlike source aliases (first existing column), blank values are skipped.

| Option          | Type         | Default    | Description                                                         |
|-----------------|--------------|------------|---------------------------------------------------------------------|
| `fields`        | list<string> | *required* | Other values: a processed field, else a raw input column.           |
| `include_value` | bool         | `true`     | Consider the value of the step first.                               |

## truncate

| Option          | Type   | Default    | Description                                                   |
|-----------------|--------|------------|---------------------------------------------------------------|
| `max_length`    | int    | *required* | Maximum length, in characters.                                |
| `ellipsis`      | string | `""`       | Appended to a truncated value, counted in the length.         |
| `word_boundary` | bool   | `false`    | Cut at the end of the last whole word.                        |

## pad

Pads a value to a minimum length, e.g. codes whose leading zeros were lost by a spreadsheet (`1000` → `01000`). A longer
value is never truncated.

| Option      | Type   | Default    | Description          |
|-------------|--------|------------|----------------------|
| `length`    | int    | *required* | Minimum length.      |
| `character` | string | `0`        | Padding character.   |
| `side`      | string | `left`     | `left` or `right`.   |

## replace

Replaces substrings, in order, without regular expression (`regex_replace` for patterns, `map` for whole values).

| Option           | Type | Default    | Description                                  |
|------------------|------|------------|----------------------------------------------|
| `replacements`   | map  | *required* | E.g. `{"Av.": "Avenue"}`.                    |
| `case_sensitive` | bool | `true`     | Case-sensitive search.                       |

## ascii

Transliterates to ASCII: accents removed (`Élodie Œuvre` → `Elodie OEuvre`), typographic punctuation normalized.

| Option        | Type   | Default  | Description                                                    |
|---------------|--------|----------|----------------------------------------------------------------|
| `remaining`   | string | `remove` | Characters still not ASCII: `remove`, `replace` or `keep`.     |
| `replacement` | string | `?`      | Replacement of the remaining characters.                       |

## keep_characters

| Option          | Type   | Default    | Description                                              |
|-----------------|--------|------------|----------------------------------------------------------|
| `keep`          | string | *required* | `digits`, `letters` (any alphabet) or `alphanumeric`.    |
| `extra`         | string | `""`       | Other characters to keep, e.g. `+` or `-`.               |
| `empty_to_null` | bool   | `true`     | Return null when nothing is kept.                        |

## json

| Option       | Type         | Default  | Description                                                           |
|--------------|--------------|----------|-----------------------------------------------------------------------|
| `mode`       | string       | `decode` | `decode` or `encode`.                                                 |
| `path`       | string\|null | `null`   | When decoding, the value to extract (`address.city`; null when missing). |
| `on_invalid` | string       | `error`  | `error`, `null` or `pass`.                                            |

Errors: `invalid_json`.

## hash

| Option      | Type         | Default  | Description                                                                 |
|-------------|--------------|----------|-----------------------------------------------------------------------------|
| `algorithm` | string       | `sha256` | Any algorithm of `hash_hmac_algos()`.                                       |
| `key`       | string\|null | `null`   | HMAC key: recommended to pseudonymize, a plain hash of a guessable value can be reversed. |

## Person names, phone numbers

Splitting person names (title, first name, last name) needs name dictionaries, and phone numbers need the
libphonenumber metadata: they are provided by separate packages, `ang3/php-etl-person-name-transformer` and
`ang3/php-etl-phone-transformer`.

## Dirty data

Files coming from third parties are rarely clean. The transformers are built for it:

- **Encodings**: `clean` converts the values which are not valid UTF-8 (Windows-1252 by default); `number` and `date`
  read them too.
- **Invisible characters**: zero width spaces, byte order marks and soft hyphens are removed; Unicode spaces (no-break,
  narrow, thin...) become regular spaces — everywhere, not only in `clean`.
- **Typography**: typographic minus signs, dashes and apostrophes are understood by `number` and `date`;
  `clean` can normalize them (`normalize_punctuation`).
- **Decorations**: currency symbols and codes, spaces, percent signs (`strip_characters`) are removed from numbers, but a
  value made of decoration only is reported as invalid instead of becoming null silently.
- **Spreadsheets**: serial dates (`date`, `spreadsheet_serial`), text markers (`clean`, `strip_leading_apostrophe`).
- **Case, accents and spacing**: `map`, `boolean` and the row conditions compare trimmed values, with inner spaces
  collapsed, case-insensitively, and accent-insensitively on demand (`ignore_accents`).
- **Null markers**: `clean` turns `N/A`, `NULL`, `-`... into null (`null_values`).

A typical text field starts with `clean`; a typical amount is `clean` then `number`, saved as a
[preset](custom-transformers.md#presets-with-chaintransformer) to reuse it.

Next: [Custom transformers and presets](custom-transformers.md)
