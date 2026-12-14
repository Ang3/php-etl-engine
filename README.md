PHP ETL Engine
==============

[![CI](https://github.com/Ang3/php-etl-engine/actions/workflows/ci.yml/badge.svg?branch=main)](https://github.com/Ang3/php-etl-engine/actions/workflows/ci.yml)
[![PHP Version Require](https://poser.pugx.org/ang3/php-etl-engine/require/php)](https://packagist.org/packages/ang3/php-etl-engine)
[![Latest Stable Version](https://poser.pugx.org/ang3/php-etl-engine/v/stable)](https://packagist.org/packages/ang3/php-etl-engine)
[![Latest Unstable Version](https://poser.pugx.org/ang3/php-etl-engine/v/unstable)](https://packagist.org/packages/ang3/php-etl-engine)
[![Total Downloads](https://poser.pugx.org/ang3/php-etl-engine/downloads)](https://packagist.org/packages/ang3/php-etl-engine)
[![License](https://poser.pugx.org/ang3/php-etl-engine/license)](https://packagist.org/packages/ang3/php-etl-engine)

The PHP ETL Engine **normalizes data row by row**, typically before storing it in a staging table. For each source row
it produces a normalized, typed row, a status and actionable errors — without failing the whole run on the first mistake,
and with a constant memory footprint, whatever the number of rows.

Pipelines are **declarative**: each field declares where its value comes from, a chain of named transformations with
options, and where it goes, and the declaration is validated before the first row — easy to build from your
application's own configuration, whatever its format.

Features
--------

  * **Named transformations** with options, chained per field, plus your own and reusable presets. The engine ships the
    transformers relying on the row (`default`, `constant`, `coalesce`, `template`); the other ones are registered on the
    builder — yours, or those of bridges:
    [ang3/php-etl-normalizer-transformer](https://github.com/Ang3/php-etl-normalizer-transformer) turns the normalizers
    of the standalone library [ang3/php-normalizer](https://github.com/Ang3/php-normalizer) (text, numbers, dates,
    emails, IBAN, phone numbers, amounts...) into transformers, and `ang3/php-etl-validator-transformer` validates with
    any Symfony constraint.
  * **Row filters and validators**, one row at a time: blank or total lines, business exclusions, conditional required
    values, comparisons.
  * **Tolerant column lookup** (case, spacing, accents) and **validation of the data structure** before the first row,
    with suggestions for the missing columns — usable on its own.
  * **Streaming**: rows are read, processed and written one at a time; batch writers; progress observers.
  * **Actionable report**: errors by code, field and stage, invalid rows by code, skipped rows by reason, invalid ratio.
  * **Light**: PHP 8.2, webmozart/assert and symfony/string only.

Installation
------------

```bash
composer require ang3/php-etl-engine
# The normalizers, to clean and parse the values
composer require ang3/php-etl-normalizer-transformer
```

Usage
-----

```php
use Ang3\Component\ETL\Bridge\Normalizer\NormalizerTransformers;
use Ang3\Component\ETL\Dataset\Dataset;
use Ang3\Component\ETL\Metadata\ComponentMetadata;
use Ang3\Component\ETL\Metadata\FieldMetadata;
use Ang3\Component\ETL\Metadata\FieldSourceMetadata;
use Ang3\Component\ETL\Metadata\FieldTargetMetadata;
use Ang3\Component\ETL\Pipeline\PipelineBuilder;

$fields = [
    new FieldMetadata(
        reference: 'amount',
        source: new FieldSourceMetadata(key: 'Total', aliases: ['Amount']),
        target: new FieldTargetMetadata('order', 'amount'),
        steps: [new ComponentMetadata('number', ['decimal_separator' => ',', 'precision' => 2, 'output' => 'string'])],
    ),
];

$engine = NormalizerTransformers::register(PipelineBuilder::create()->writer($myWriter))->buildEngine();
$report = $engine->process(Dataset::fromArrays($fields, $rows));
```

Documentation
-------------

The cookbook covers everything, from the first pipeline to large datasets and complete recipes:

  * 🇬🇧 [English](docs/en/index.md)
  * 🇫🇷 [Français](docs/fr/index.md)

See the [changelog](CHANGELOG.md) for the history of the changes.

Resources
---------

  * [Report issues](https://github.com/Ang3/php-etl-engine/issues) and
    [send Pull Requests](https://github.com/Ang3/php-etl-engine/pulls)
    in the [main repository](https://github.com/Ang3/php-etl-engine)
