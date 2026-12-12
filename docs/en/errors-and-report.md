# Errors and report

> 🇫🇷 [Version française](../fr/errors-and-report.md) · [← Cookbook](index.md)

## Three kinds of failures

| Failure                    | Effect                                                                                      |
|----------------------------|---------------------------------------------------------------------------------------------|
| **Field error**            | Never fatal. Each failing field produces one error; the row is invalid but still written.   |
| **Writer error**           | Reported, the run goes on — or fatal with `stopOnWriteError()`. Opening and closing failures are fatal. |
| **Observer error**         | Never fatal: reported as a technical error, the run goes on.                                 |
| **Configuration / dataset error** | Fatal: invalid configuration (before the first row), broken row source.              |

## EtlError

Every failure becomes an immutable `EtlError`:

| Property                                | Description                                                          |
|-----------------------------------------|----------------------------------------------------------------------|
| `errorCode`                             | `EtlErrorCode`, e.g. `invalid_date`, `missing_required_field`.       |
| `type`                                  | `ErrorType::Validation` (the data) or `ErrorType::Technical` (the engine, the configuration, a bug). |
| `stage`                                 | `ErrorStage`: `configuration`, `field_resolution`, `field_transformation`, `row_filtering`, `row_validation`, `writing`, `pipeline`, `observer`. |
| `message`                               | English message, for logs.                                           |
| `errorParameters`                       | Structured parameters (`field`, `value`, `expected`, `transformer`...). |
| `appCode` / `appCodeParameters`         | Your own code, when a component sets one.                            |
| `field`, `rawValue`                     | Field and raw value involved.                                        |
| `rowIndex`, `sourceLineNumber`          | Position of the row.                                                 |

Build user-facing, translated messages from `errorCode` + `errorParameters` (or `appCode`), not from `message`. The
`type` tells who can fix it: validation errors are the data provider's, technical ones are yours.

## The report

`EtlReport` is returned by `Engine::process()`:

- counters: `processedRows()`, `validRows()`, `invalidRows()`, `skippedRows()`, `writtenRows()`, `errorCount()`;
- `sampleErrors()`: the first errors (100 by default), to keep the memory bounded;
- `hasFatalError()` / `fatalError()`;
- `configurationViolations()`: the violations when the configuration was invalid.

The report is not a persistence mechanism: **store every error from your writer** (each `ProcessedRow` carries its
errors), e.g. in the staging table, to build complete rejection reports.

```php
$report = $engine->process($dataset);

if ($report->hasFatalError()) {
    // nothing or not everything was processed: configuration or source problem
}

$errorRate = $report->processedRows() > 0 ? $report->invalidRows() / $report->processedRows() : 0;
```

Next: [Large datasets](large-datasets.md)
