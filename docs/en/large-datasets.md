# Large datasets

> 🇫🇷 [Version française](../fr/large-datasets.md) · [← Cookbook](index.md)

The engine is designed to normalize millions of rows with a constant memory footprint.

## What the engine guarantees

- Rows are **streamed**: each row is read, processed and handed to the writer before the next one is read. None is kept
  afterwards.
- The context and the output row of a row are dropped once it is written.
- Caches are bounded by the configuration, never by the data: the options of each step are resolved once.
- The report keeps counters and a capped sample of errors (`new EtlReport(maxSampleErrors: ...)`).

## What you must do

**Read the source lazily.** Give a generator, never an array of all the rows:

```php
function readCsv(string $path): \Generator
{
    $handle = fopen($path, 'rb');
    $headers = fgetcsv($handle, separator: ';');

    while (false !== ($line = fgetcsv($handle, separator: ';'))) {
        yield array_combine($headers, $line);
    }

    fclose($handle);
}

$dataset = Dataset::fromArrays($fields, readCsv('/path/to/file.csv'), firstSourceLineNumber: 2);
```

**Write in batches.** Extend [`AbstractBatchWriter`](writers-and-observers.md#writing-by-batches): the rows are flushed
every N rows (e.g. multi-row inserts) instead of one query per row, and the memory stays bounded by the batch size.

**Report the progress sparingly.** A [`ProgressObserver`](writers-and-observers.md#reporting-progress) with an interval of a
few thousand rows is enough; updating a database row for every processed row would slow the run down.

**Do not accumulate in your components.** A transformer or a writer must not keep data per row in its properties (a
lookup cache must be bounded).

**With Doctrine**, avoid the ORM for the staging writes (use DBAL bulk inserts), or clear the entity manager after each
batch.

Next: [Recipes](recipes.md)
