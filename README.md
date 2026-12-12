PHP ETL Engine
==============

[![CI](https://github.com/Ang3/php-etl-engine/actions/workflows/ci.yml/badge.svg?branch=main)](https://github.com/Ang3/php-etl-engine/actions/workflows/ci.yml)
[![PHP Version Require](https://img.shields.io/badge/php-%3E%3D8.2-8892BF.svg)](composer.json)

The PHP ETL Engine **normalizes data row by row**, typically before storing it in a staging table. For each source row
it produces a normalized, typed row, a status and actionable errors — without failing the whole run on the first mistake,
and with a constant memory footprint, whatever the number of rows.

Pipelines are **driven by configuration**: each field declares where its value comes from, a chain of named
transformations with options, and where it goes. The configuration is validated before the first row.

Installation
------------

```bash
composer require ang3/php-etl-engine
```

Requires PHP >= 8.2. No other dependency.

Usage
-----

```php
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
        steps: [new ComponentMetadata('number', ['decimal_separator' => ',', 'minor_units' => 2])],
    ),
];

$engine = PipelineBuilder::create()->writer($myWriter)->buildEngine();
$report = $engine->process(Dataset::fromArrays($fields, $rows));
```

Generic transformers are included: `clean`, `case`, `default`, `constant`, `map`, `regex_extract`, `regex_replace`,
`number`, `boolean`, `date` and `template`. Write your own by implementing `FieldTransformerInterface`.

Documentation
-------------

The cookbook covers everything, from the first pipeline to large datasets:

  * 🇬🇧 [English](docs/en/index.md)
  * 🇫🇷 [Français](docs/fr/index.md)

Resources
---------

  * [Report issues](https://github.com/Ang3/php-etl-engine/issues) and
    [send Pull Requests](https://github.com/Ang3/php-etl-engine/pulls)
    in the [main repository](https://github.com/Ang3/php-etl-engine)
