# Démarrage

> 🇬🇧 [English version](../en/getting-started.md) · [← Cookbook](index.md)

## Installation

```bash
composer require ang3/php-etl-engine ang3/php-etl-normalizer-transformer
```

Nécessite PHP 8.2 ou plus. Le moteur ne requiert que webmozart/assert et symfony/string ; `ang3/php-etl-normalizer-transformer` apporte les
[normaliseurs](https://github.com/Ang3/php-normalizer) (`clean`, `number`, `date`…) utilisés par les exemples.

## Un exemple complet

Normaliser un export CSV de commandes : la colonne d'identifiant peut s'appeler `Order ID` ou `order_id`, les totaux ont
une virgule décimale et un symbole monétaire, les dates sont au format jour/mois/année.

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

// 1. Décrire les champs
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

// 2. Fournir les lignes (n'importe quel iterable : un générateur les lit en flux depuis le fichier)
$rows = [
    ['order_id' => ' A-001 ', 'Total' => '1 234,50 €', 'Order date' => '15/01/2024'],
    ['order_id' => 'A-002', 'Total' => 'abc', 'Order date' => '31/02/2024'],
];
$dataset = Dataset::fromArrays($fields, $rows, firstSourceLineNumber: 2);

// 3. Décider quoi faire de chaque ligne traitée
$writer = new CallbackWriter(function (ProcessedRow $row, ContextInterface $context): void {
    if ($row->isValid()) {
        // par exemple, insérer $row->output->all() dans une table de staging
        return;
    }

    foreach ($row->errors as $error) {
        // par exemple, enregistrer « ligne X : champ Y : message » pour un rapport de rejet
        printf("Line %d, field %s: %s\n", $row->sourceLineNumber, $error->fieldReference(), $error->message);
    }
});

// 4. Construire et exécuter
$engine = NormalizerTransformers::register(PipelineBuilder::create()->writer($writer))->buildEngine();
$report = $engine->process($dataset);

printf('%d rows, %d valid, %d invalid', $report->processedRows(), $report->validRows(), $report->invalidRows());
```

La première ligne donne `['reference' => 'A-001', 'amount' => 123450, 'ordered_at' => DateTimeImmutable(2024-01-15 00:00 Europe/Paris)]`.
La seconde est invalide : deux erreurs (`invalid_number` sur `amount`, `invalid_date` sur `ordered_at`), avec le format
attendu dans leurs paramètres.

## Ce que fait le builder

`PipelineBuilder` monte un `DefaultPipeline` avec :

- les [transformers génériques](transformers.md) enregistrés par défaut (ajoutez les vôtres avec `addTransformer()`, et les
  normaliseurs avec `NormalizerTransformers::register()`) ;
- un validateur de configuration qui utilise le même registre : la configuration est contrôlée avant la première ligne ;
- une [recherche des colonnes](data-structure.md) tolérante (casse, espaces, accents) et une validation de la structure
  des données quand leurs colonnes sont connues ;
- les implémentations par défaut de tous les autres composants (contexte, lignes de sortie, erreurs).

Seul le writer est obligatoire. Ajoutez des [observateurs](writers-and-observers.md#observateurs) avec `addObserver()`. `stopOnWriteError()` arrête le traitement au premier échec du writer (par défaut, l'échec
est rapporté et le traitement continue).

## Options d'exécution

Les options passées à `Engine::process()` sont accessibles à tous les composants via le contexte, pour chaque ligne :

```php
$engine->process($dataset, ['reference_date' => new DateTimeImmutable('2024-01-31')]);

// dans un transformer, un writer…
$referenceDate = $context->getOption('reference_date');
```

Suite : [Champs, sources et cibles](fields.md)
