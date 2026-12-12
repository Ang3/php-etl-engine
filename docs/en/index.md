# PHP ETL Engine — Cookbook

> 🇫🇷 [Version française](../fr/index.md)

The PHP ETL Engine **normalizes data row by row** so that a writer can store it in an intermediate destination
(typically a staging table). For each source row it produces a normalized, typed row, a status and actionable errors.

What happens next — grouping rows, rules spanning several rows, matching existing data, final import — is the job of
your application, from the staging destination.

## How it works

```
Dataset (definition: fields, row filters, row validators + rows, streamed)
   │
   ▼
Configuration validation ── invalid? ──► fatal error, no row processed
   │
   ▼
Structure validation (known columns) ── errors? ──► fatal error, no row processed
   │
   ▼
Writer opened (lifecycle-aware writers)
   │
   ▼  for each row, one at a time
Row filters (raw input) ─► skipped?
   │
   ▼
Field processing: resolve the raw value ─► run the named steps (transformers)
   │
   ▼
Row filters (normalized values) ─► row validators
   │
   ▼
ProcessedRow (input, output, status, errors) ─► Writer ─► observers notified
   │
   ▼
Writer closed (always, once opened)
   │
   ▼
EtlReport (counters, error samples, fatal error)
```

- A **field** says where its value comes from (`source`), how it is transformed (`steps`) and where it goes (`target`).
- A **step** references a **transformer** by name, with options. Transformers are registered in a registry.
- Errors never stop the run: each failing field produces an error, the row is marked invalid and still handed to the
  writer, which decides what to do with it.
- The configuration (unknown transformers, invalid options...) is validated **before the first row**.

## Table of contents

1. [Getting started](getting-started.md)
2. [Fields, sources and targets](fields.md)
3. [Generic transformers reference](transformers.md)
4. [Custom transformers and presets](custom-transformers.md)
5. [Row filters and validators](row-rules.md)
6. [Writers and observers](writers-and-observers.md)
7. [Columns and data structure](data-structure.md)
8. [Errors and report](errors-and-report.md)
9. [Large datasets](large-datasets.md)
10. [Recipes](recipes.md)
