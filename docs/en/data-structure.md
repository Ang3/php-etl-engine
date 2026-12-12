# Columns and data structure

> 🇫🇷 [Version française](../fr/data-structure.md) · [← Cookbook](index.md)

A **column** is a key of the input rows, whatever the source: a CSV header, a JSON property, a SQL column...

## Finding the columns

A field source lists the column names to look for: the `key`, then the `aliases`. Each candidate is tried in order, first
by its exact name, then by its **normalized** name — so that `" ORDER  ID "`, `"Order ID"` and `"order id"` match.

By default (`ColumnNormalizer`), names are compared:

- trimmed, inner spaces collapsed, Unicode spaces and invisible characters handled;
- case-insensitively;
- accent-insensitively (`Numéro` matches `Numero`).

```php
use Ang3\Component\ETL\Column\ColumnNormalizer;

$engine = PipelineBuilder::create()
    // "_", "-" and "." count as spaces: "order_id" matches "Order ID"
    ->columnNormalizer(new ColumnNormalizer(separatorsAsSpaces: true))
    ->writer($writer)
    ->buildEngine();
```

| Option               | Default | Description                                   |
|----------------------|---------|-----------------------------------------------|
| `caseSensitive`      | `false` | Case-sensitive comparison.                    |
| `ignoreAccents`      | `true`  | Accent-insensitive comparison.                |
| `separatorsAsSpaces` | `false` | `_`, `-` and `.` count as spaces.             |

The same lookup applies wherever a column is read by name: field sources, row filters and conditions, validators,
templates (through the context smart getter).

**Ambiguity is never resolved silently**: when a candidate matches several columns once normalized (e.g. `Name` and
`NAME`), the value is not read and the row gets an `ambiguous_column` error.

To read the columns by their exact name only, use `->columnResolver(new DefaultColumnResolver())`.

## Validating the structure before processing

When the dataset knows its columns before its rows (`ColumnsAwareDatasetInterface`, e.g. the header of a file), the
pipeline checks them against the fields **before the first row**:

```php
$dataset = Dataset::fromArrays($definition, $rows, firstSourceLineNumber: 2, columns: $columns);
```

| Violation                    | Severity                                 | Meaning                                                   |
|------------------------------|------------------------------------------|-----------------------------------------------------------|
| `missing_required_column`    | error                                    | No column for a required field.                           |
| `missing_column`             | warning                                  | No column for an optional field: its default value is used. |
| `ambiguous_column`           | error                                    | The field matches several columns once normalized.        |
| `duplicate_column`           | error when a field uses it, else warning | The same column appears several times.                    |
| `multiple_candidate_columns` | warning                                  | The key and an alias are both present: the first is used. |
| `unknown_column`             | warning (error with `unknownColumnsAsErrors()`) | A column used by no field.                         |
| `empty_column`               | warning                                  | A column without name.                                    |

Missing columns come with a **suggestion**, the closest unused column: `No column found for the field "reference"
(expected "Order ID"). Did you mean "Ordr ID"?`. Fields without source are never reported as missing (they may be
computed).

With errors, the run is aborted before the first row (stage `structure`, code `structure_violation`, a validation error:
the data provider can fix it); the writer is not opened. The details are in `$report->structureReport()`: the violations
and the column used by each field (`mapping`). Use `->failOnStructureErrors(false)` to only report them.

## Checking data without processing it

The structure validator works on its own — e.g. to give an immediate feedback when data is submitted, before processing
it:

```php
$validator = PipelineBuilder::create()->getStructureValidator(); // same normalization as the pipeline

$structure = $validator->validate($definition, $columns);

if ($structure->hasErrors()) {
    foreach ($structure->errors() as $violation) {
        // $violation->type, $violation->field, $violation->column, $violation->suggestion, $violation->message
    }
}
```

Next: [Errors and report](errors-and-report.md)
