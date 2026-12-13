# Getting started

> 🇫🇷 [Version française](../fr/getting-started.md) · [← Cookbook](index.md)

## Installation

```bash
composer require ang3/php-etl-engine ang3/php-etl-normalizer-transformer
```

Requires PHP 8.2 or higher. The engine requires webmozart/assert and symfony/string only; `ang3/php-etl-normalizer-transformer` brings the
[normalizers](https://github.com/Ang3/php-normalizer) (`clean`, `number`, `date`...) used by the examples.

## A complete example

Normalize a CSV export of orders: the identifier column may be named `Order ID` or `order_id`, totals use a decimal comma
and a currency symbol, dates are written day/month/year.

```php
use Ang3\Component\ETL\Bridge\Normalizer\NormalizerTransformers;
use Ang3\Component\ETL\Contract\ContextInterface;
use Ang3\Component\ETL\Dataset\Dataset;
use Ang3\Component\ETL\Metadata\ComponentMetadata;
use Ang3\Component\ETL\Metadata\FieldMetadata;
use Ang3\Component\ETL\Metadata\FieldSourceMetadata;
use Ang3\Component\ETL\Metadata\FieldTargetMetadata;
use Ang3\Component\ETL\Pipeline\PipelineBuilder;
use Ang3\Component\ETL\Result\ProcessedRow;
use Ang3\Component\ETL\Writer\CallbackWriter;

// 1. Describe the fields
$fields = [
    new FieldMetadata(
        reference: 'reference',
        source: new FieldSourceMetadata(key: 'Order ID', aliases: ['order_id'], required: true),
        target: new FieldTargetMetadata('order', 'reference'),
        steps: [new ComponentMetadata('clean')],
    ),
    new FieldMetadata(
        reference: 'amount',
        source: new FieldSourceMetadata('Total'),
        target: new FieldTargetMetadata('order', 'amount'),
        steps: [new ComponentMetadata('number', ['decimal_separator' => ',', 'minor_units' => 2])],
    ),
    new FieldMetadata(
        reference: 'ordered_at',
        source: new FieldSourceMetadata('Order date'),
        target: new FieldTargetMetadata('order', 'ordered_at'),
        steps: [new ComponentMetadata('date', ['formats' => ['d/m/Y', 'd/m/Y H:i'], 'timezone' => 'Europe/Paris'])],
    ),
];

// 2. Give the rows (any iterable: a generator streams them from the file)
$rows = [
    ['order_id' => ' A-001 ', 'Total' => '1 234,50 €', 'Order date' => '15/01/2024'],
    ['order_id' => 'A-002', 'Total' => 'abc', 'Order date' => '31/02/2024'],
];
$dataset = Dataset::fromArrays($fields, $rows, firstSourceLineNumber: 2);

// 3. Decide what to do with each processed row
$writer = new CallbackWriter(function (ProcessedRow $row, ContextInterface $context): void {
    if ($row->isValid()) {
        // e.g. insert $row->output->all() into a staging table
        return;
    }

    foreach ($row->errors as $error) {
        // e.g. store "line X: field Y: message" for a rejection report
        printf("Line %d, field %s: %s\n", $row->sourceLineNumber, $error->fieldReference(), $error->message);
    }
});

// 4. Build and run
$engine = NormalizerTransformers::register(PipelineBuilder::create()->writer($writer))->buildEngine();
$report = $engine->process($dataset);

printf('%d rows, %d valid, %d invalid', $report->processedRows(), $report->validRows(), $report->invalidRows());
```

The first row is normalized to `['reference' => 'A-001', 'amount' => 123450, 'ordered_at' => DateTimeImmutable(2024-01-15 00:00 Europe/Paris)]`.
The second row is invalid: two errors (`invalid_number` on `amount`, `invalid_date` on `ordered_at`), with the expected
format in their parameters.

## What the builder does

`PipelineBuilder` wires a `DefaultPipeline` with:

- the [generic transformers](transformers.md) registered by default (add yours with `addTransformer()`, and the
  normalizers with `NormalizerTransformers::register()`);
- a configuration validator using the same registry: the configuration is checked before the first row;
- a tolerant [column lookup](data-structure.md) (case, spacing, accents) and a structure validation of the data when its
  columns are known;
- default implementations of every other component (context, output rows, errors).

Only the writer is required. Add [observers](writers-and-observers.md#observers) with `addObserver()`. Use `stopOnWriteError()` to abort the run on the first writer failure (by default it is
reported and the run goes on).

## Run options

Options given to `Engine::process()` are exposed to every component through the context, for every row:

```php
$engine->process($dataset, ['reference_date' => new DateTimeImmutable('2024-01-31')]);

// in a transformer, a writer...
$referenceDate = $context->getOption('reference_date');
```

Next: [Fields, sources and targets](fields.md)
