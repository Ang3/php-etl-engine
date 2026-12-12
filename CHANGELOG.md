# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project adheres to
[Semantic Versioning](https://semver.org/spec/v2.0.0.html). Until 1.0, minor versions may contain breaking changes.

## [0.2.0] - Unreleased

### Added

- Generic transformers: `email`, `iban` (cleaning, structure and check digits), `bic`, `url`, `uuid`, `split`,
  `coalesce`, `truncate`, `pad`, `replace`, `ascii`, `keep_characters`, `json` and `hash`, with dedicated error codes
  (`invalid_email`, `invalid_iban`, `invalid_bic`, `invalid_url`, `invalid_uuid`, `invalid_json`).
- `TransformerTrait` and `StringHelper` are public helpers for custom transformers and bridges (previously internal).

### Changed

- The library is described as a declarative engine: it never reads an application configuration, the consumer builds
  the definition from its own.
- What needs a library or data evolving over time (validation against maintained references, countries and currencies,
  phone numbers, person names) is left to bridge packages named `ang3/php-etl-<name>-transformer`.

## [0.1.0] - 2026-12-13

First release: a declarative engine normalizing data row by row, for a writer to store the result in an
intermediate destination.

### Added

- **Pipeline**: `Engine`, `DefaultPipeline` and `PipelineBuilder` (only the writer is required). Rows are streamed one at
  a time; run options are exposed to every component through the context.
- **Fields**: source (key, aliases, default, required), target (virtual fields without target), named transformation
  steps and free-form metadata.
- **Configurable components**: `ConfigurableComponentInterface`, typed options (`OptionsSchema`, `OptionDefinition`)
  with defaults, allowed values, custom validators and consumer metadata; `ComponentRegistry`.
- **Configuration validation** before the first row, and on its own (`DefaultConfigurationValidator`), every violation
  being located by its path (e.g. `fields[3].steps[1].options.decimal_separator`).
- **Generic transformers**: `clean`, `case`, `default`, `constant`, `map`, `regex_extract`, `regex_replace`, `number`,
  `boolean`, `date` and `template`, built for dirty data (encodings, invisible characters, typography, decorations,
  spreadsheet serial dates); `ChainTransformer` presets.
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
- **Helpers**: `Dataset` (with a lazy `fromArrays()`), rows, row iterator, context and factories.
- **Cookbook** in English and French, with tested examples.

[0.2.0]: https://github.com/Ang3/php-etl-engine/compare/v0.1.0...v0.2.0
[0.1.0]: https://github.com/Ang3/php-etl-engine/releases/tag/v0.1.0
