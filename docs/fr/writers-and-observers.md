# Writers et observateurs

> 🇬🇧 [English version](../en/writers-and-observers.md) · [← Cookbook](index.md)

## Writers

Le writer reçoit chaque ligne traitée, valide ou non, et décide quoi en faire :

```php
interface WriterInterface
{
    public function write(ProcessedRow $row, ContextInterface $context): void;
}
```

Un `ProcessedRow` porte la ligne d'entrée (`input`), la ligne de sortie (`output`), son statut (`isValid()` /
`isInvalid()`), sa position (`rowIndex`, `sourceLineNumber`), ses erreurs (`errors`, `list<EtlError>`) et, pour une ligne ignorée
(`isSkipped()`), son motif (`skipReason`).

Writers prêts à l'emploi :

- `CallbackWriter` — délègue à une closure : prototypes, petits traitements, tests.
- `AbstractBatchWriter` — accumule les lignes et les écrit par lots (voir plus bas).

Pensez à ignorer les champs virtuels (sans cible) au moment d'enregistrer la sortie : `$field->hasTarget()`.

### Cycle de vie d'une exécution

Implémentez `LifecycleAwareWriterInterface` pour être prévenu du début et de la fin de l'exécution :

```php
interface LifecycleAwareWriterInterface extends WriterInterface
{
    public function open(DatasetInterface $dataset, array $options): void;
    public function close(EtlReport $report): void;
}
```

- `open()` est appelée une fois la configuration validée, avant la première ligne. Si elle échoue, l'exécution est
  interrompue (erreur fatale, étape `writing`, code `writer_failed`) et `close()` n'est pas appelée.
- `close()` est appelée dès lors que `open()` a réussi, **toujours** — même quand l'exécution est interrompue.
  `$report->hasFatalError()` indique si l'exécution est allée au bout. Si elle échoue, l'exécution se termine par une
  erreur fatale (si l'exécution était déjà interrompue, la première erreur fatale est conservée et l'échec de fermeture
  est ajouté aux erreurs).

### Écrire par lots

Héritez de `AbstractBatchWriter` et implémentez `flush()` : les lignes sont accumulées puis écrites toutes les
`batchSize` lignes, et une dernière fois à la fin de l'exécution. La mémoire utilisée est bornée par la taille des lots.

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

Bon à savoir :

- Les lignes restantes sont écrites à la fin de l'exécution, même si elle a été interrompue (elles ont été traitées).
  Redéfinissez `close()` pour changer ce comportement.
- Un lot en échec est rapporté sur la ligne qui a déclenché son écriture (étape `writing`), et il n'est pas retenté avec
  le lot suivant.
- Redéfinissez `open()` (en appelant le parent) pour préparer la destination, par exemple purger les lignes d'une
  tentative précédente.

## Observateurs

Un observateur suit une exécution sans y participer :

```php
interface PipelineObserverInterface
{
    public function onStart(DatasetInterface $dataset, array $options): void;
    public function onRowProcessed(ProcessedRow $row, EtlReport $report): void;
    public function onFinish(EtlReport $report): void;
}
```

- `onStart()` est appelée en premier, `onFinish()` en dernier — quoi qu'il arrive, après la fermeture du writer.
- `onRowProcessed()` est appelée après la transmission de chaque ligne au writer, que celui-ci ait réussi ou non.
- **L'échec d'un observateur ne compromet jamais l'exécution** : il est rapporté comme une erreur technique (étape
  `observer`, code `observer_failed`), l'exécution continue et les observateurs suivants sont quand même notifiés.

Héritez de `AbstractPipelineObserver` pour n'implémenter que les méthodes utiles. Enregistrez les observateurs avec le
builder :

```php
$engine = PipelineBuilder::create()
    ->writer($writer)
    ->addObserver($myObserver)
    ->buildEngine();
```

### Suivre la progression

`ProgressObserver` appelle une closure toutes les N lignes, puis une dernière fois à la fin :

```php
use Ang3\Component\ETL\Observer\ProgressObserver;
use Ang3\Component\ETL\Result\EtlReport;

$progress = new ProgressObserver(function (EtlReport $report, bool $finished): void {
    // par exemple UPDATE imports SET processed_rows = ?, invalid_rows = ? WHERE id = ?
    printf("%d rows processed%s\n", $report->processedRows(), $finished ? ' (done)' : '');
}, interval: 5000);
```

Suite : [Colonnes et structure des données](data-structure.md)
