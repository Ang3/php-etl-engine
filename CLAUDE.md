# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project

Declarative ETL engine (`ang3/php-etl-engine`), namespace `Ang3\Component\ETL\`. Requires PHP >= 8.2. This is a library (composer `type: component`), not an application — there is no entrypoint to run, only the source under `src/`.

## Language

- Always communicate with the user in French unless explicitly asked otherwise.
- Explanations, plans, reviews, summaries, questions and status updates must be written in French.
- All source code must remain in English.
- All identifiers, class names, method names, variable names, comments, PHPDoc and technical code documentation must remain in English.
- Keep literal command output, error messages and third-party messages in their original language when quoting them.
- Git commit messages must remain in English if a commit is explicitly requested.

## Commands

Run natively (composer deps are already vendored) or inside the Docker PHP container via `make bash`.

```bash
composer install              # install dependencies

bin/check-code                # static analysis: vendor/bin/phpstan analyse src (level: max, see phpstan.neon)
bin/fix-code                  # code style: vendor/bin/php-cs-fixer fix src, then tests
bin/test                      # vendor/bin/phpunit
```

All three scripts forward extra args (`"$@"`) to the underlying tool, e.g. `bin/check-code --no-progress` or `bin/test --filter=SomeTest`.

Tests live under `tests/` (PSR-4 `Ang3\Component\ETL\Tests\`, mirroring `src/`'s structure), configured by `phpunit.xml.dist` (PHPUnit 11, via `symfony/test-pack`). `phpstan.neon`'s `paths` only cover `src/` — test code isn't statically analyzed.

Docker (optional, local dev environment): `make build`, `make up`, `make bash` (shell into the `php` container), `make down`, `make logs`.

CI (`.github/workflows/ci.yml`) runs on every push to `main` and every PR: `tests` (PHPUnit, matrix PHP 8.2/8.3/8.4), `static-analysis` (`bin/check-code`) and `code-style` (`bin/fix-code --dry-run --diff`), each as a separate job on PHP 8.2 unless matrixed.

## Architecture

The library is declarative, not configuration-driven: it never reads an application configuration, the consumer builds the definition from its own. It normalizes a dataset row by row, for a writer to store the result in an intermediate destination (typically a staging table). Everything spanning several rows (grouping, aggregation, matching existing data, final import) is the consumer's job and must stay out of the library. Everything is built around small, replaceable interfaces in `src/Contract/`, with default implementations alongside them.

### Core flow

`Engine::process(DatasetInterface $dataset, array $options = []): EtlReport` (`src/Engine.php`) runs a `PipelineInterface`. `PipelineBuilder` (`src/Pipeline/PipelineBuilder.php`) builds a `DefaultPipeline` sharing a single transformer registry between the field processor and the configuration validator, with the generic transformers registered by default; only the writer is required.

`DefaultPipeline` (`src/Pipeline/DefaultPipeline.php`):

1. Takes the `Definition` of the dataset (`DatasetInterface::getDefinition()`: fields, row filters, row validators) and validates it with the `ConfigurationValidatorInterface` (mandatory). Violations are fatal (stage `Configuration`), exposed by `EtlReport::configurationViolations()`, and no row is processed.
2. For each row of `DatasetInterface::getRows()` (streamed, one at a time): creates an output row (`OutputRowFactoryInterface`) and a context (`ContextFactoryInterface`, receiving the run options), runs the before-fields row filters, processes every field with `FieldProcessorInterface` (one `EtlError` per failing field), then — only when every field is valid — the after-fields row filters and every row validator, through `RowRulesProcessorInterface` (`DefaultRowRulesProcessor`). A filter skips the row (`RowStatus::Skipped`, `SkipReason`, counted apart); a broken validator rule is a validation error (`RowValidationException`, stage `RowValidation`).
3. Hands a `ProcessedRow` (input, output, status `Valid`/`Invalid`, errors, position) to `WriterInterface::write()` regardless of its validity, then notifies the observers (`onRowProcessed`).
4. A writer failure is reported and the run goes on, or is fatal with `stopOnWriteError`. A dataset-level failure is fatal (stage `Pipeline`).

Lifecycle: observers `onStart` → configuration validation → structure validation (`ColumnsAwareDatasetInterface` with known columns, `StructureValidatorInterface`/`DefaultStructureValidator`; errors are fatal unless `failOnStructureErrors` is false) → `LifecycleAwareWriterInterface::open()` (failure: fatal, no close) → rows → `close($report)` (always once opened, after an abort too; the report tells whether the run completed; a failure is fatal unless a fatal error already exists) → observers `onFinish`. Observer failures are never fatal (stage `Observer`, code `ObserverFailed`). `AbstractBatchWriter` buffers rows and flushes them by batches (bounded memory); `AbstractPipelineObserver` and `ProgressObserver` help writing observers.

No row is kept once written: memory must not grow with the number of rows (keep it that way in every new component).

### Fields and transformation

`FieldMetadata` (final, readonly): `reference`, optional `FieldSourceMetadata` (key, aliases, default, required), optional `FieldTargetMetadata` (subject, field; none means a virtual field), `steps` (list of `ComponentMetadata`: transformer name + raw options) and free-form `metadata`.

`DefaultFieldProcessor` resolves the raw value through `FieldValueResolverInterface` (`DefaultFieldValueResolver` + `ColumnResolverInterface`: `NormalizingColumnResolver` by default, `DefaultColumnResolver` for exact names), then runs the steps in order, taking each transformer from a `ComponentRegistry<FieldTransformerInterface>` and resolving its options once (cached in a `WeakMap`). Unexpected throwables are wrapped in `FieldProcessingException` (stage, step index, transformer name); `EtlException`s are rethrown untouched.

### Configurable components

`ConfigurableComponentInterface` (name + `OptionsSchema`) is the base of named components: `FieldTransformerInterface`, `RowFilterInterface`, `RowValidatorInterface`. Row rules work on one row at a time; generic ones live in `src/Filter/Generic/` and `src/Validator/Generic/` and share `Rule\Condition`. `OptionsSchema`/`OptionDefinition`/`OptionType` (`src/Options/`) describe and resolve options without dependency (defaults, unknown keys, types, list/map items, allowed values, custom validators, consumer `metadata`), collecting every violation as a `ConfigurationViolation` with its path (e.g. `fields[3].steps[1].options.decimal_separator`). `ComponentRegistry` indexes components by name. `DefaultConfigurationValidator` validates a `Definition` without any data. `ChainTransformer` composes configured steps into a reusable named preset.

The generic transformers live in `src/Transformer/Generic/` (`GenericTransformers::all()`/`registry()`): only the transformers relying on the row or the configuration (`default`, `constant`, `coalesce`, `template`). The normalization of one value (text, numbers, dates, emails, IBAN, phone numbers...) belongs to the normalizers of `ang3/php-normalizer` (sibling repository `../php-normalizer`), which the engine does not depend on: `ang3/php-etl-normalizer-transformer` (sibling repository) makes them transformers. That adapter is a dev dependency of the engine for the documentation and its tests (path repositories, volumes in `compose.yaml`, `COMPOSER_ROOT_VERSION`). `Transformer\TransformerTrait` (typed option access, errors) is public for custom transformers; `Text\StringHelper` is internal (column and condition comparisons only).

### Columns and structure

A column is a key of the input rows, whatever the source (never assume a file). `ColumnNormalizer` (case, spacing, accents, optional separators) and `ColumnMatcher` (candidates tried in order, exact then normalized; ambiguity never resolved silently) are shared by `NormalizingColumnResolver` (runtime, per-dataset index) and `DefaultStructureValidator` (before the first row, `StructureReport` with violations, severities, suggestions and the field → column mapping), so that both always agree.

### Context and rows

`ContextInterface` (`DefaultContext`) is the per-row state: dataset, input, output, position, smart getter (`get()`/`has()`: cache → output → exact input → tolerant column lookup through the column resolver given by `DefaultContextFactory`), per-row cache (`remember`/`recall`) and run options (`getOption`). `RowMetadata` (mutable, `ArrayAccess`), `IndexedRowMetadata` (immutable, positioned), `ArrayRowIterator`, `Dataset` (with `fromArrays()`, lazy) and `CallbackWriter` are ready-to-use helpers.

### Error handling

Exceptions extend `EtlException` (`EtlErrorCode`, structured `errorParameters`, optional consumer `appCode`/`appCodeParameters`), split into `ValidationEtlException` (data: `InvalidFieldValueException` with a specific code and details, `MissingRequiredFieldValueException`, `UnsupportedFieldValueException`) and `TechnicalEtlException` (engine/configuration: `InvalidConfigurationException`, `UnknownComponentException`, `FieldProcessingException`, `MissingContextValueException`). `DefaultErrorFactory` turns any throwable into an immutable `EtlError` (code, type, stage, parameters, field, raw value, position). `EtlReport` holds row counters (by status, invalid rows by code, skipped rows by reason), error counters (by code, app code, field, stage, type), `invalidRatio()`, a capped error sample, the fatal error, the configuration violations and the run timestamps; every counter is bounded by distinct keys, never by rows. Full persistence of errors is the writer's job. Data exceptions implement `StagedExceptionInterface` so that errors carry their precise stage.

### Documentation

The cookbook lives in `docs/en/` (default) and `docs/fr/` (same pages, same code samples). Update both languages whenever the public behavior changes; the getting started example and the main recipe are covered by `tests/Documentation/`. Record every user-facing change in `CHANGELOG.md`. Examples stay generic: no vocabulary from a consumer's business domain.

## Code style

- Prefer `readonly` classes/properties and constructor promotion, matching existing code.
- `.php-cs-fixer.dist.php` applies `@Symfony` rules plus a required license header on every file; run `bin/fix-code` rather than hand-formatting.
- `phpstan.neon` runs at `level: max` against `src/` only, with `treatPhpDocTypesAsCertain: false`.
- Stay compatible with PHP 8.2 (no typed class constants, readonly anonymous classes, property hooks...): the Docker image runs PHP 8.2.
- Rely on maintained libraries rather than reimplementing (webmozart/assert, symfony/string); a new dependency must be maintained, widely used and justified. No PHP extension beyond those required by these libraries and their polyfills (ctype, iconv, filter).
- The library is not released yet: prefer a clean design over backward compatibility.
