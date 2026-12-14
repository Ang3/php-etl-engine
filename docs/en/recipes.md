# Recipes

> 🇫🇷 [Version française](../fr/recipes.md) · [← Cookbook](index.md)

## From a CSV file to a staging table

The complete chain: lazy reading, structure validation, cleaning, presets, row rules, batch writing, progress and
decision. This recipe is covered by a test of the library.

```php
use Ang3\Component\ETL\Contract\Enum\FilterPhase;
use Ang3\Component\ETL\Dataset\Dataset;
use Ang3\Component\ETL\Definition\Definition;
use Ang3\Component\ETL\Metadata\ComponentMetadata;
use Ang3\Component\ETL\Metadata\FieldMetadata;
use Ang3\Component\ETL\Metadata\FieldSourceMetadata;
use Ang3\Component\ETL\Metadata\FieldTargetMetadata;
use Ang3\Component\ETL\Metadata\RowFilterMetadata;
use Ang3\Component\ETL\Observer\ProgressObserver;
use Ang3\Component\ETL\Bridge\Normalizer\NormalizerTransformers;
use Ang3\Component\ETL\Pipeline\PipelineBuilder;
use Ang3\Component\ETL\Result\EtlReport;
use Ang3\Component\ETL\Transformer\ChainTransformer;

// 1. Read the file lazily: the columns first, then one row at a time
$handle = fopen($path, 'rb');
$columns = fgetcsv($handle, separator: ';', escape: '');
$rows = (static function () use ($handle, $columns): \Generator {
    while (false !== ($line = fgetcsv($handle, separator: ';', escape: ''))) {
        yield array_combine($columns, array_pad($line, count($columns), null));
    }

    fclose($handle);
})();

// 2. Describe the expected data
$definition = new Definition(
    fields: [
        new FieldMetadata('reference', new FieldSourceMetadata('Order ID', required: true), new FieldTargetMetadata('order', 'reference'), [new ComponentMetadata('clean')]),
        new FieldMetadata('customer', new FieldSourceMetadata('Customer', required: true), new FieldTargetMetadata('order', 'customer'), [new ComponentMetadata('clean')]),
        new FieldMetadata('email', new FieldSourceMetadata('Email'), new FieldTargetMetadata('order', 'email'), [new ComponentMetadata('clean'), new ComponentMetadata('case', ['mode' => 'lower'])]),
        new FieldMetadata('phone', new FieldSourceMetadata('Phone'), new FieldTargetMetadata('order', 'phone'), [new ComponentMetadata('clean')]),
        new FieldMetadata('total', new FieldSourceMetadata('Total', ['Amount']), new FieldTargetMetadata('order', 'total'), [new ComponentMetadata('decimal_amount')]),
        new FieldMetadata('ordered_at', new FieldSourceMetadata('Order date'), new FieldTargetMetadata('order', 'ordered_at'), [new ComponentMetadata('date', ['formats' => ['d/m/Y'], 'timezone' => 'Europe/Paris'])]),
    ],
    filters: [
        RowFilterMetadata::create('blank_row'),
        RowFilterMetadata::create('value', ['field' => 'Order ID', 'operator' => 'equals', 'value' => 'total', 'code' => 'total_line']),
        RowFilterMetadata::create('value', ['field' => 'total', 'operator' => 'equals', 'value' => '0.00', 'code' => 'zero_total'], FilterPhase::AfterFields),
    ],
    validators: [
        new ComponentMetadata('at_least_one', ['fields' => ['email', 'phone']]),
    ],
);

// 3. Store every processed row, by batches: see "Writers and observers" (StagingTableWriter)
$writer = new StagingTableWriter($pdo, $importId);

// 4. Build the pipeline, with a reusable preset for the amounts and a progress report
$builder = NormalizerTransformers::register(PipelineBuilder::create()->writer($writer));
$builder->addTransformer(ChainTransformer::fromRegistry('decimal_amount', [
    new ComponentMetadata('clean'),
    new ComponentMetadata('number', ['decimal_separator' => ',', 'precision' => 2, 'output' => 'string']),
], $builder->getTransformers()));
$builder->addObserver(new ProgressObserver(function (EtlReport $report, bool $finished): void {
    // e.g. update the progress of the import
}, interval: 5000));

$report = $builder->buildEngine()->process(Dataset::fromArrays($definition, $rows, firstSourceLineNumber: 2, columns: $columns));

// 5. Decide (see "Errors and report")
if ($report->hasFatalError()) {
    // configuration, structure (e.g. a missing column) or source problem: $report->structureReport() tells which
} elseif ($report->invalidRatio() > 0.05) {
    // too many invalid rows: $report->invalidRowCountsByCode() details why
}
```

Things worth noticing:

- A byte order mark at the beginning of the file sticks to the first column name (`"\u{FEFF}Order ID"`): the tolerant
  column lookup still finds it, for the fields as well as for the row filters.
- The blank lines, the total line and the zero totals are skipped (not invalid), each with its reason.
- `Total` or `Amount` are accepted for the same field: a file using `Amount` is read the same way.

## Numbers and amounts

```php
// "1 234,50", "−12,50" → exact decimal string "1234.50"
new ComponentMetadata('number', ['decimal_separator' => ',', 'precision' => 2, 'output' => 'string']),

// "1999" meaning 19.99 (two implied decimals in the source) → 19.99
new ComponentMetadata('number', ['input_scale' => 2]),

// "1,234.56" (English notation) → 1234.56
new ComponentMetadata('number', ['thousands_separators' => [',']]),

// unknown notation: the last separator is the decimal one when both are present
new ComponentMetadata('number', ['decimal_separator' => 'auto']),
```

The number normalizer reads numbers, not currencies. An amount with its currency (`1 234,50 €`, `EUR 1 234,50`), exact
and checked against the decimals of its currency, is the job of the money normalizer of `ang3/php-money-normalizer`:

```php
NormalizerTransformers::register($builder, ['money' => MoneyNormalizer::class]);

// "1 234,50 €" → 123450 (minor units of the currency)
new ComponentMetadata('money', ['currency' => 'EUR', 'decimal_separator' => ',', 'format' => 'minor']),
```

## Dates

```php
// with or without time
new ComponentMetadata('date', ['formats' => ['d/m/Y H:i:s', 'd/m/Y H:i', 'd/m/Y'], 'timezone' => 'Europe/Paris']),

// spreadsheet cells exported as numbers (45306 → 2024-01-15), or text dates
new ComponentMetadata('date', ['formats' => ['d/m/Y'], 'spreadsheet_serial' => '1900']),

// localized month names
new ComponentMetadata('date', ['formats' => ['j F Y'], 'replacements' => ['janvier' => 'January', 'février' => 'February']]),

// a date only, stored at noon to avoid any timezone shift
new ComponentMetadata('date', ['formats' => ['d/m/Y'], 'time' => 'noon']),
```

## Rows of different kinds in the same data

Some sources mix several kinds of rows, e.g. a header row followed by its detail rows. Compute the kind of each row in a
virtual field, then let your application group the rows from the staging destination:

```php
new FieldMetadata('row_kind', new FieldSourceMetadata('Type'), steps: [
    new ComponentMetadata('map', ['map' => ['H' => 'header', 'D' => 'detail'], 'unknown' => 'error']),
]),
```

A row validator can then require values depending on the kind:

```php
new ComponentMetadata('required', ['fields' => ['quantity', 'unit_price'], 'when_field' => 'row_kind', 'when_value' => 'detail']),
```

## Values to build

```php
// a label made of other values
new FieldMetadata('label', target: new FieldTargetMetadata('order', 'label'), steps: [
    new ComponentMetadata('template', ['template' => 'Order {reference} — {customer}']),
]),

// a value missing from the source
new FieldMetadata('currency', target: new FieldTargetMetadata('order', 'currency'), steps: [
    new ComponentMetadata('constant', ['value' => 'EUR']),
]),
```
