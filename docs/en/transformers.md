# Generic transformers reference

> 🇫🇷 [Version française](../fr/transformers.md) · [← Cookbook](index.md)

The engine ships the transformers relying on the **row** or on the **configuration**. `PipelineBuilder` registers them
by default; outside the builder, use `GenericTransformers::registry()` or `GenericTransformers::all()`.

| Name                    | Purpose                              |
|-------------------------|--------------------------------------|
| [`default`](#default)   | Replace a missing value              |
| [`constant`](#constant) | Fixed value                          |
| [`coalesce`](#coalesce) | First filled value among several     |
| [`template`](#template) | Build a text from other values       |

The other transformations — cleaning, parsing and validating the values — are transformers registered on the builder:
yours ([custom transformers](custom-transformers.md)), or those of the [bridges](#bridges).

---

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

## coalesce

Returns the first filled value among the value of the step and other values of the row — e.g. the first phone number
among several columns. Unlike source aliases (first existing column), blank values are skipped.

| Option          | Type         | Default    | Description                                                         |
|-----------------|--------------|------------|---------------------------------------------------------------------|
| `fields`        | list<string> | *required* | Other values: a processed field, else a raw input column.           |
| `include_value` | bool         | `true`     | Consider the value of the step first.                               |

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
spaces or accents (`{Customer number}`). `{@value}` is the value received by the step. Use `{` and `}` for literal braces.

Errors: `missing_template_value`, `unsupported_field_value`.

## Bridges

| Package                                   | Provides                                                                           |
|-------------------------------------------|------------------------------------------------------------------------------------|
| `ang3/php-etl-normalizer-transformer`     | Transformers of values: `clean`, `case`, `number`, `date`, `boolean`, `email`, `iban`, `map`, `split`... and phone numbers, countries, amounts, person names |
| `ang3/php-etl-validator-transformer`      | Validation with any Symfony constraint (`Iban` registry, `Bic`, `Isbn`, `Luhn`...) |

Register them on the builder, e.g. `NormalizerTransformers::register($builder)`; their options are described in their own
documentation.

Next: [Custom transformers and presets](custom-transformers.md)
