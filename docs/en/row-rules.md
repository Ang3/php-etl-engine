# Row filters and validators

> 🇫🇷 [Version française](../fr/row-rules.md) · [← Cookbook](index.md)

Fields work value by value. Row rules work on a whole row — **one row at a time**: rules spanning several rows (duplicates,
totals...) belong to your application, from the staging destination.

They are declared in the `Definition`, next to the fields:

```php
use Ang3\Component\ETL\Contract\Enum\FilterPhase;
use Ang3\Component\ETL\Definition\Definition;
use Ang3\Component\ETL\Metadata\ComponentMetadata;
use Ang3\Component\ETL\Metadata\RowFilterMetadata;

$definition = new Definition(
    fields: $fields,
    filters: [
        RowFilterMetadata::create('blank_row'),
        RowFilterMetadata::create('value', ['field' => 'Label', 'operator' => 'equals', 'value' => 'total', 'code' => 'total_line']),
        RowFilterMetadata::create('value', ['field' => 'amount', 'operator' => 'equals', 'value' => 0], FilterPhase::AfterFields),
    ],
    validators: [
        new ComponentMetadata('at_least_one', ['fields' => ['email', 'phone']]),
        new ComponentMetadata('compare', ['left' => 'due_at', 'operator' => 'gte', 'right' => 'ordered_at']),
    ],
);

$dataset = Dataset::fromArrays($definition, $rows);
```

## Processing order

```
filters "before_fields" ─► fields ─► filters "after_fields" ─► validators ─► writer
```

Each stage runs only if the previous ones neither skipped the row nor failed:

- the **after-fields filters** and the **validators** run only when every field is valid (a malformed value would
  otherwise produce misleading cascading errors);
- every validator runs, so that all the broken rules of a row are reported at once.

## Filters

A filter **skips** a row: the row is neither valid nor invalid, it gets the `skipped` status, is counted apart
(`EtlReport::skippedRows()`) and is still handed to the writer, with its reason (`ProcessedRow::$skipReason`: code,
message, parameters, filter name).

| Phase           | Reads                    | Use for                                                                 |
|-----------------|--------------------------|-------------------------------------------------------------------------|
| `BeforeFields`  | the raw input            | rows which do not follow the format: blank lines, totals, repeated headers |
| `AfterFields`   | the normalized values    | business exclusions: zero amounts, cancelled items...                   |

The first filter skipping the row wins. A filter throwing an exception makes the row invalid (stage `row_filtering`).

### blank_row

Skips the rows whose values are all blank (empty or whitespace only, Unicode spaces included).

| Option    | Type         | Default | Description                                                     |
|-----------|--------------|---------|-----------------------------------------------------------------|
| `columns` | list<string> | `[]`    | Input columns to check (all the columns of the row by default). |

### value

Skips the rows matching a [condition](#conditions).

| Option      | Type         | Default          | Description                          |
|-------------|--------------|------------------|--------------------------------------|
| *condition* |              |                  | See [conditions](#conditions).       |
| `code`      | string       | `filtered_value` | Code of the skip reason.             |
| `message`   | string\|null | `null`           | Message of the skip reason.          |

## Validators

A validator checks a rule involving several values of the row. A broken rule is a validation error (code
`row_validation_failed`, stage `row_validation`) with the `validator` and the `fields` involved in its parameters.

### required

Every listed field must be filled — optionally only when a [condition](#conditions) prefixed with `when_` matches.

| Option      | Type         | Default    | Description                                      |
|-------------|--------------|------------|--------------------------------------------------|
| `fields`    | list<string> | *required* | Fields which must be filled.                     |
| `when_*`    |              |            | Optional condition (`when_field`, `when_operator`, `when_value`...). |

```php
// The company name is required for companies and associations
new ComponentMetadata('required', [
    'fields' => ['company_name'],
    'when_field' => 'customer_type',
    'when_operator' => 'in',
    'when_values' => ['company', 'association'],
]),
```

### at_least_one

| Option   | Type         | Default    | Description                                 |
|----------|--------------|------------|---------------------------------------------|
| `fields` | list<string> | *required* | At least two fields.                        |
| `min`    | int          | `1`        | Minimum number of filled fields.            |

### compare

Compares a value with another value of the row or with a fixed value. Numbers, dates (`DateTimeInterface`) and strings are
compared; comparing values of different kinds is a technical error (a configuration mistake).

| Option          | Type         | Default    | Description                                             |
|-----------------|--------------|------------|---------------------------------------------------------|
| `left`          | string       | *required* | Field compared.                                         |
| `operator`      | string       | *required* | `lt`, `lte`, `gt`, `gte`, `eq` or `neq`.                |
| `right`         | string\|null | `null`     | Field compared with...                                  |
| `value`         | mixed        | `null`     | ...or fixed value compared with.                        |
| `allow_missing` | bool         | `true`     | Ignore the rule when a value is missing.                |

## Conditions

The `value` filter and the `required` validator (prefixed with `when_`) share these options:

| Option           | Type         | Default    | Description                                                                         |
|------------------|--------------|------------|-------------------------------------------------------------------------------------|
| `field`          | string       | *required* | Any context key: a processed field, else a raw input column.                        |
| `operator`       | string       | `equals`   | `equals`, `not_equals`, `in`, `not_in`, `empty`, `not_empty` or `matches`.          |
| `value`          | mixed        | `null`     | Compared value (`equals`, `not_equals`).                                            |
| `values`         | list         | `[]`       | Compared values (`in`, `not_in`).                                                   |
| `pattern`        | string\|null | `null`     | Regular expression (`matches`).                                                     |
| `case_sensitive` | bool         | `false`    | Case-sensitive comparison.                                                          |
| `ignore_accents` | bool         | `false`    | Accent-insensitive comparison.                                                      |

Values are compared as trimmed strings, inner spaces collapsed (numbers and dates included). A missing value is empty and never equals anything.

## Custom filters and validators

Implement `RowFilterInterface` (return a `SkipReason`, or null to keep the row) or `RowValidatorInterface` (throw a
`RowValidationException`), then register them:

```php
$engine = PipelineBuilder::create()
    ->addRowFilter(new MyFilter())
    ->addRowValidator(new MyValidator())
    ->writer($writer)
    ->buildEngine();
```

Like transformers, they are named, configured through an options schema validated before the first row, and stateless.

Next: [Writers and observers](writers-and-observers.md)
