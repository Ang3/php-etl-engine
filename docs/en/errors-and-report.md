# Errors and report

> 🇫🇷 [Version française](../fr/errors-and-report.md) · [← Cookbook](index.md)

## Three kinds of failures

| Failure                    | Effect                                                                                      |
|----------------------------|---------------------------------------------------------------------------------------------|
| **Field error**            | Never fatal. Each failing field produces one error; the row is invalid but still written — unless the [policy of the field](fields.md#invalid-values) makes it a warning or skips the row. |
| **Writer error**           | Reported, the run goes on — or fatal with `stopOnWriteError()`. Opening and closing failures are fatal. |
| **Observer error**         | Never fatal: reported as a technical error, the run goes on.                                 |
| **Configuration / dataset error** | Fatal: invalid configuration (before the first row), broken row source.              |
| **Structure error**        | Fatal by default, before the first row: missing required or ambiguous columns ([details](data-structure.md)). |

## EtlError

Every failure becomes an immutable `EtlError`:

| Property                                | Description                                                          |
|-----------------------------------------|----------------------------------------------------------------------|
| `errorCode`                             | `EtlErrorCode`, e.g. `invalid_date`, `missing_required_field`.       |
| `type`                                  | `ErrorType::Validation` (the data) or `ErrorType::Technical` (the engine, the configuration, a bug). |
| `stage`                                 | `ErrorStage`: `configuration`, `structure`, `field_resolution`, `field_transformation`, `row_filtering`, `row_validation`, `writing`, `pipeline`, `observer`. |
| `message`                               | English message, for logs.                                           |
| `errorParameters`                       | Structured parameters (`field`, `value`, `expected`, `transformer`...). |
| `appCode` / `appCodeParameters`         | Your own code, when a component sets one.                            |
| `field`, `rawValue`                     | Field and raw value involved.                                        |
| `rowIndex`, `sourceLineNumber`          | Position of the row.                                                 |

Build user-facing, translated messages from `errorCode` + `errorParameters` (or `appCode`), not from `message`. The
`type` tells who can fix it: validation errors are the data provider's, technical ones are yours.

## The report

`EtlReport` is returned by `Engine::process()`. Every counter is bounded by the number of distinct codes, fields or
reasons — never by the number of rows.

| Method                         | Content                                                                            |
|--------------------------------|------------------------------------------------------------------------------------|
| `processedRows()`              | Rows read from the source.                                                         |
| `validRows()` / `invalidRows()` / `skippedRows()` | Rows by status.                                                 |
| `writtenRows()`                | Rows accepted by the writer (a batch writer may not have flushed them yet).        |
| `invalidRatio()`               | Invalid rows among the rows which were not skipped, between 0 and 1.               |
| `errorCount()`                 | Number of errors (a row may have several).                                         |
| `errorCountsByCode()`          | Errors by code, e.g. `['invalid_date' => 12, 'invalid_number' => 3]`.              |
| `errorCountsByField()`         | Errors by field, for the errors related to a field.                                |
| `errorCountsByStage()`         | Errors by stage.                                                                   |
| `errorCountsByType()`          | Errors by type: `validation` (the data) and `technical`.                           |
| `errorCountsByAppCode()`       | Errors by application code, for the errors carrying one.                           |
| `invalidRowCountsByCode()`     | Invalid rows by code: a row counts once per distinct code.                         |
| `skippedRowCountsByReason()`   | Skipped rows by skip reason code.                                                  |
| `sampleErrors()`               | The first errors (100 by default: `new EtlReport(maxSampleErrors: ...)`).          |
| `warningCount()` / `rowsWithWarnings()` | Warnings: errors of fields which did not invalidate their row ([policies](fields.md#invalid-values)), and the rows having some. |
| `warningCountsByCode()` / `warningCountsByField()` | Warnings by code and by field.                         |
| `sampleWarnings()`             | The first warnings, capped like the errors.                                        |
| `hasFatalError()` / `fatalError()` | Whether the run was aborted, and why.                                          |
| `configurationViolations()`    | The violations when the configuration was invalid.                                 |
| `structureReport()`            | The [structure validation](data-structure.md), when the columns were known.        |
| `startedAt()` / `finishedAt()` / `duration()` | When the run started and finished, its duration in seconds.         |

The report is not a persistence mechanism: **store every error from your writer** (each `ProcessedRow` carries its
errors), e.g. in the staging table, to build complete rejection reports.

The same goes for the warnings (`ProcessedRow::$warnings`).

### Deciding what to do with a run

```php
$report = $engine->process($dataset);

if ($report->hasFatalError()) {
    // nothing or not everything was processed: configuration, source or writer problem
} elseif (($report->errorCountsByType()['technical'] ?? 0) > 0) {
    // a component failed: investigate before going further
} elseif ($report->invalidRatio() > 0.05) {
    // too many invalid rows (above 5 %): reject the file, with the details per code
    $details = $report->invalidRowCountsByCode(); // e.g. ['invalid_date' => 120, 'missing_required_field' => 8]
} else {
    // acceptable: the invalid rows are excluded, the valid ones go on
}
```

Next: [Large datasets](large-datasets.md)
