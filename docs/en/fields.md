# Fields, sources and targets

> 🇫🇷 [Version française](../fr/fields.md) · [← Cookbook](index.md)

A field is described by a `FieldMetadata`:

| Property    | Role                                                                                       |
|-------------|--------------------------------------------------------------------------------------------|
| `reference` | Unique name of the field, key of the value in the output row.                              |
| `source`    | Where the raw value is read (`FieldSourceMetadata`). Optional.                             |
| `target`    | Where the value goes (`FieldTargetMetadata`). Optional: a field without target is virtual. |
| `steps`     | Ordered named transformations (`ComponentMetadata`). Optional.                             |
| `metadata`  | Free-form information for your application (label, help, UI hints...).                     |

Fields are processed **in their declaration order**: a field can use the value of the fields declared before it.

## Sources

```php
new FieldSourceMetadata(
    key: 'Order ID',       // input column
    aliases: ['order_id'], // other accepted column names, tried in order
    default: null,         // value used when no column is found
    required: false,       // true: a missing column is an error (missing_required_field)
);
```

Without source, the column named like the field reference is read. Column names are compared tolerantly (case,
spacing, accents): see [Columns and data structure](data-structure.md).

## Targets and virtual fields

`FieldTargetMetadata(subject, field)` tells your writer where the value goes, e.g. `('order', 'amount')`. The library
does not interpret it: your writer does.

A field **without target is virtual**: it is computed and available to the next fields (and in the output row), but your
writer should not store it. Typical uses: a row type, an intermediate value.

```php
new FieldMetadata('row_type', source: new FieldSourceMetadata('Type'), steps: [
    new ComponentMetadata('map', ['map' => ['H' => 'header'], 'unknown' => 'default', 'default' => 'line']),
]),
```

## Steps

Each step references a transformer by name, with options:

```php
steps: [
    new ComponentMetadata('clean'),
    new ComponentMetadata('number', ['decimal_separator' => ',']),
    new ComponentMetadata('default', ['value' => 0]),
],
```

The output of a step is the input of the next one. A field without steps keeps its raw value. Options are validated
before the first row and resolved once.

## Invalid values

By default, a field whose value is invalid (a date which cannot be read, a malformed phone number...) makes its row
invalid. Its `onInvalid` policy changes that, field by field:

| `InvalidFieldPolicy` | The row                                     | The field                                                       |
|----------------------|---------------------------------------------|-----------------------------------------------------------------|
| `Error` (default)    | Invalid, the error is reported.             | —                                                               |
| `Null`               | Stays valid, the error becomes a warning.   | `null`.                                                         |
| `Keep`               | Stays valid, the error becomes a warning.   | Its last valid value: the one given to the failing step (`null` when the source cannot be read). |
| `Skip`               | Skipped (reason `invalid_field`), the error becomes a warning. | —                                        |

```php
use Ang3\Component\ETL\Metadata\InvalidFieldPolicy;

// An optional phone number: a malformed one is dropped, the contact is still imported
new FieldMetadata('phone', new FieldSourceMetadata('Phone'), steps: [
    new ComponentMetadata('clean'),
    new ComponentMetadata('phone', ['region' => 'FR']),
], onInvalid: InvalidFieldPolicy::Null);
```

- Every field of the row is still processed, so that all its errors are reported. An error of another field (with the
  `Error` policy) makes the row invalid, whatever the policies of the other fields: the warnings of an invalid row are
  not reported, its errors are.
- Only the **validation errors** (the data) follow the policy. The technical errors (an unexpected exception, a bug)
  always make the row invalid.
- The warnings are carried by the row (`ProcessedRow::$warnings`, for the writer to store them) and counted by the
  report ([`warningCount()`, `warningCountsByCode()`...](errors-and-report.md#the-report)).

## The context

Every component receives the `ContextInterface` of the current row. It gives access to:

- `input()` / `getInput()` — the raw input row;
- `output()` / `getOutput()` / `set()` — the output row being built;
- `get()` / `has()` — a smart getter: per-row cache, then output, then input — by its exact name, else with the
  tolerant [column lookup](data-structure.md) (so `{reference}` in a template reads the processed value when it exists,
  the raw column otherwise, and a row filter finds `Order ID` even if the column is named `ORDER ID`);
- `remember()` / `recall()` — a per-row cache, e.g. for an expensive lookup shared by several fields;
- `getOption()` — the [run options](getting-started.md#run-options);
- `rowIndex()` / `sourceLineNumber()` — the position of the row, for error reports;
- `dataset()` — the dataset being processed.

A new context is created for each row and dropped once the row is written.

## Rows and datasets

- `Definition` — the fields, [row filters and validators](row-rules.md) of a dataset.
- `Dataset` — ready-to-use dataset, from a `Definition` or simply a list of fields, optionally with its columns (to
  [validate its structure](data-structure.md#validating-the-structure-before-processing)).
  `Dataset::fromArrays($definition, $rows, $firstSourceLineNumber)` wraps plain arrays into positioned rows, lazily
  (a generator stays streamed).
- `IndexedRowMetadata` — immutable input row with its index and source line number.
- `RowMetadata` — mutable row, used for output rows (also `ArrayAccess`).
- `ArrayRowIterator` — in-memory row iterator.
- Implement `DatasetInterface` to read your own source.

Next: [Generic transformers reference](transformers.md)
