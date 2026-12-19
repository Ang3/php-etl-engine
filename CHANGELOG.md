# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project adheres to
[Semantic Versioning](https://semver.org/spec/v2.0.0.html). Until 1.0, minor versions may contain breaking changes.

## [0.3.0] - 2026-12-19

### Added

- Policy of the invalid values, field by field: `FieldMetadata::$onInvalid` (`InvalidFieldPolicy`). `Error` (default)
  keeps the current behaviour, the row is invalid; `Null` and `Keep` keep the row valid with the field set to null or to
  its last valid value; `Skip` skips the row (reason `invalid_field`). Only the validation errors follow the policy, the
  technical errors always make the row invalid.
- Warnings: the errors which did not invalidate their row are carried by `ProcessedRow::$warnings` and counted by the
  report (`warningCount()`, `rowsWithWarnings()`, `warningCountsByCode()`, `warningCountsByField()`,
  `sampleWarnings()`).

## [0.2.0] - 2026-12-14

### Added

- Enum options: `OptionDefinition` takes a backed enum (`enum:`), for an option or the items of a list; the backed values
  of a configuration and the cases are accepted, and resolved as cases.

### Changed

- The choices of the generic components are enums, resolved as cases: `ConditionOperator` (row conditions and the
  `value` filter), `ComparisonOperator` (`compare` validator), `DefaultWhen` (`default` transformer) and `MissingValue`
  (`template` transformer). The configurations keep their values (`"equals"`, `"gte"`...).
- Documentation: it speaks of transformers only, the transformers of values coming from bridges such as
  `ang3/php-etl-normalizer-transformer`; the examples read numbers without currency, and the amounts with their currency
  through a `money` transformer.

## [0.1.1] - 2026-12-14

First version published on Packagist, with the same content as 0.1.0: the Packagist record of 0.1.0 still pointed to a
former commit of the tag.

## [0.1.0] - 2026-12-14

First release: a declarative engine normalizing data row by row, for a writer to store the result in an
intermediate destination.

### Added

- **Pipeline**: `Engine`, `DefaultPipeline` and `PipelineBuilder` (only the writer is required). Rows are streamed one at
  a time; run options are exposed to every component through the context.
- **Fields**: source (key, aliases, default, required), target (virtual fields without target), named transformation
  steps and free-form metadata.
- **Configurable components**: `ConfigurableComponentInterface`, typed options (`OptionsSchema`, `OptionDefinition`)
  with defaults, allowed values, custom validators, a validator of the options as a whole (`withValidator()`) and
  consumer metadata; `ComponentRegistry`.
- **Configuration validation** before the first row, and on its own (`DefaultConfigurationValidator`), every violation
  being located by its path (e.g. `fields[3].steps[1].options.decimal_separator`).
- **Generic transformers** relying on the row: `default`, `constant`, `coalesce` and `template`; `ChainTransformer`
  presets; `TransformerTrait` for custom transformers. The normalization of the values (text, numbers, dates, emails,
  IBAN...) is provided by the normalizers of `ang3/php-normalizer`, registered as transformers with
  `ang3/php-etl-normalizer-transformer`.
- **Row filters** (`blank_row`, `value`) before or after the fields, with a skipped status and a skip reason; **row
  validators** (`required`, optionally conditional, `at_least_one`, `compare`).
- **Columns**: tolerant lookup (`ColumnNormalizer`, `ColumnMatcher`, `NormalizingColumnResolver`) applied to the field
  sources and to the context smart getter; ambiguity is never resolved silently.
- **Data structure validation** (`DefaultStructureValidator`): missing (with suggestions), ambiguous, duplicate, unknown
  and empty columns, before the first row or on its own.
- **Writers**: `LifecycleAwareWriterInterface` (open / close, also after an aborted run), `AbstractBatchWriter`,
  `CallbackWriter`.
- **Observers**: `PipelineObserverInterface`, `AbstractPipelineObserver`, `ProgressObserver`; an observer failure never
  aborts the run.
- **Report**: row counters by status, invalid rows by error code, skipped rows by reason, errors by code, application
  code, field, stage and type, invalid ratio, capped error samples, fatal error, configuration violations, structure
  report and duration — every counter bounded by distinct keys, never by rows.
- **Errors**: validation and technical errors with stable codes, precise stages and structured parameters, for
  translated user-facing messages.
- **Helpers**: `Dataset` (with a lazy `fromArrays()`), rows, row iterator, context and factories; the comparisons of
  names and values ignore the accents with symfony/string.
- **Cookbook** in English and French, with tested examples.

[0.2.0]: https://github.com/Ang3/php-etl-engine/compare/v0.1.1...v0.2.0
[0.1.1]: https://github.com/Ang3/php-etl-engine/releases/tag/v0.1.1
[0.1.0]: https://github.com/Ang3/php-etl-engine/releases/tag/v0.1.0
