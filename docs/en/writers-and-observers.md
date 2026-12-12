# Writers and observers

> 🇫🇷 [Version française](../fr/writers-and-observers.md) · [← Cookbook](index.md)

## Writers

The writer receives every processed row, valid or not, and decides what to do with it:

```php
interface WriterInterface
{
    public function write(ProcessedRow $row, ContextInterface $context): void;
}
```

A `ProcessedRow` carries the `input` row, the `output` row, its `status` (`isValid()` / `isInvalid()`), its position
(`rowIndex`, `sourceLineNumber`), its `errors` (`list<EtlError>`) and, for a skipped row (`isSkipped()`), its
`skipReason`.

Ready-to-use writers:

- `CallbackWriter` — delegates to a closure: prototypes, small jobs, tests.
- `AbstractBatchWriter` — buffers the rows and flushes them by batches (see below).

Remember to skip the virtual fields (without target) when storing the output: `$field->hasTarget()`.

### Run lifecycle

Implement `LifecycleAwareWriterInterface` to be told when the run starts and ends:

```php
interface LifecycleAwareWriterInterface extends WriterInterface
{
    public function open(DatasetInterface $dataset, array $options): void;
    public function close(EtlReport $report): void;
}
```

- `open()` is called once the configuration is valid, before the first row. If it fails, the run is aborted (fatal
  error, stage `writing`, code `writer_failed`) and `close()` is not called.
- `close()` is called once `open()` succeeded, **always** — even when the run is aborted. `$report->hasFatalError()`
  tells whether the run completed. If it fails, the run ends with a fatal error (when the run was already aborted, the
  first fatal error is kept and the closing failure is added to the errors).

### Writing by batches

Extend `AbstractBatchWriter` and implement `flush()`: the rows are buffered and flushed every `batchSize` rows, then once
more when the run ends. The memory used is bounded by the batch size.

```php
use Ang3\Component\ETL\Result\ProcessedRow;
use Ang3\Component\ETL\Writer\AbstractBatchWriter;

final class StagingTableWriter extends AbstractBatchWriter
{
    public function __construct(private readonly \PDO $pdo, private readonly string $importId)
    {
        parent::__construct(batchSize: 1000);
    }

    /**
     * @param list<ProcessedRow> $rows
     */
    protected function flush(array $rows): void
    {
        $placeholders = [];
        $values = [];

        foreach ($rows as $row) {
            $placeholders[] = '(?, ?, ?, ?)';
            array_push(
                $values,
                $this->importId,
                $row->sourceLineNumber,
                json_encode($row->output->all(), \JSON_THROW_ON_ERROR),
                json_encode(array_map(static fn ($error) => [
                    'code' => $error->errorCode->value,
                    'field' => $error->fieldReference(),
                    'parameters' => $error->errorParameters,
                ], $row->errors), \JSON_THROW_ON_ERROR),
            );
        }

        $this->pdo
            ->prepare('INSERT INTO staging_rows (import_id, line, data, errors) VALUES '.implode(', ', $placeholders))
            ->execute($values);
    }
}
```

Good to know:

- The remaining rows are flushed when the run ends, even if it was aborted (they were processed). Override `close()` to
  change that.
- A failing flush is reported on the row which triggered it (stage `writing`), and the batch is not retried with the next
  one.
- Override `open()` (call the parent) to prepare the destination, e.g. purge the rows of a previous attempt.

## Observers

An observer follows a run without taking part in it:

```php
interface PipelineObserverInterface
{
    public function onStart(DatasetInterface $dataset, array $options): void;
    public function onRowProcessed(ProcessedRow $row, EtlReport $report): void;
    public function onFinish(EtlReport $report): void;
}
```

- `onStart()` is called first, `onFinish()` last — whatever happens, after the writer was closed.
- `onRowProcessed()` is called after each row was handed to the writer, whether the writer succeeded or not.
- **An observer failure never compromises the run**: it is reported as a technical error (stage `observer`, code
  `observer_failed`), the run goes on and the next observers are still notified.

Extend `AbstractPipelineObserver` to implement only the methods you need. Register observers with the builder:

```php
$engine = PipelineBuilder::create()
    ->writer($writer)
    ->addObserver($myObserver)
    ->buildEngine();
```

### Reporting progress

`ProgressObserver` calls a closure every N rows, then once at the end:

```php
use Ang3\Component\ETL\Observer\ProgressObserver;
use Ang3\Component\ETL\Result\EtlReport;

$progress = new ProgressObserver(function (EtlReport $report, bool $finished): void {
    // e.g. UPDATE imports SET processed_rows = ?, invalid_rows = ? WHERE id = ?
    printf("%d rows processed%s\n", $report->processedRows(), $finished ? ' (done)' : '');
}, interval: 5000);
```

Next: [Columns and data structure](data-structure.md)
