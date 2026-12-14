# Recettes

> 🇬🇧 [English version](../en/recipes.md) · [← Cookbook](index.md)

## D'un fichier CSV à une table de staging

La chaîne complète : lecture en flux, validation de la structure, nettoyage, préréglages, règles de ligne, écriture par
lots, progression et décision. Cette recette est couverte par un test de la librairie.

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

// 1. Lire le fichier en flux : les colonnes d'abord, puis une ligne à la fois
$handle = fopen($path, 'rb');
$columns = fgetcsv($handle, separator: ';', escape: '');
$rows = (static function () use ($handle, $columns): \Generator {
    while (false !== ($line = fgetcsv($handle, separator: ';', escape: ''))) {
        yield array_combine($columns, array_pad($line, count($columns), null));
    }

    fclose($handle);
})();

// 2. Décrire les données attendues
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

// 3. Enregistrer chaque ligne traitée, par lots : voir « Writers et observateurs » (StagingTableWriter)
$writer = new StagingTableWriter($pdo, $importId);

// 4. Construire le pipeline, avec un préréglage réutilisable pour les montants et un suivi de progression
$builder = NormalizerTransformers::register(PipelineBuilder::create()->writer($writer));
$builder->addTransformer(ChainTransformer::fromRegistry('decimal_amount', [
    new ComponentMetadata('clean'),
    new ComponentMetadata('number', ['decimal_separator' => ',', 'precision' => 2, 'output' => 'string']),
], $builder->getTransformers()));
$builder->addObserver(new ProgressObserver(function (EtlReport $report, bool $finished): void {
    // par exemple, mettre à jour la progression de l'import
}, interval: 5000));

$report = $builder->buildEngine()->process(Dataset::fromArrays($definition, $rows, firstSourceLineNumber: 2, columns: $columns));

// 5. Décider (voir « Erreurs et rapport »)
if ($report->hasFatalError()) {
    // problème de configuration, de structure (par exemple une colonne absente) ou de source : $report->structureReport() précise lequel
} elseif ($report->invalidRatio() > 0.05) {
    // trop de lignes invalides : $report->invalidRowCountsByCode() en détaille les raisons
}
```

À noter :

- Un BOM en début de fichier reste collé au premier nom de colonne (`"\u{FEFF}Order ID"`) : la recherche tolérante des
  colonnes le trouve quand même, pour les champs comme pour les filtres de ligne.
- Les lignes vides, la ligne de total et les totaux nuls sont ignorés (pas invalides), chacun avec son motif.
- `Total` ou `Amount` sont acceptés pour le même champ : un fichier utilisant `Amount` est lu de la même façon.

## Nombres et montants

```php
// "1 234,50", "−12,50" → chaîne décimale exacte "1234.50"
new ComponentMetadata('number', ['decimal_separator' => ',', 'precision' => 2, 'output' => 'string']),

// "1999" signifiant 19,99 (deux décimales implicites dans la source) → 19.99
new ComponentMetadata('number', ['input_scale' => 2]),

// "1,234.56" (notation anglaise) → 1234.56
new ComponentMetadata('number', ['thousands_separators' => [',']]),

// notation inconnue : le dernier séparateur est décimal quand les deux sont présents
new ComponentMetadata('number', ['decimal_separator' => 'auto']),
```

Le normaliseur de nombres lit des nombres, pas des devises. Un montant avec sa devise (`1 234,50 €`, `EUR 1 234,50`),
exact et contrôlé selon les décimales de sa devise, relève du normaliseur de montants de `ang3/php-money-normalizer` :

```php
NormalizerTransformers::register($builder, ['money' => MoneyNormalizer::class]);

// "1 234,50 €" → 123450 (unités mineures de la devise)
new ComponentMetadata('money', ['currency' => 'EUR', 'decimal_separator' => ',', 'format' => 'minor']),
```

## Dates

```php
// avec ou sans heure
new ComponentMetadata('date', ['formats' => ['d/m/Y H:i:s', 'd/m/Y H:i', 'd/m/Y'], 'timezone' => 'Europe/Paris']),

// cellules de tableur exportées en nombre (45306 → 2024-01-15), ou dates en texte
new ComponentMetadata('date', ['formats' => ['d/m/Y'], 'spreadsheet_serial' => '1900']),

// noms de mois en français
new ComponentMetadata('date', ['formats' => ['j F Y'], 'replacements' => ['janvier' => 'January', 'février' => 'February']]),

// une date seule, enregistrée à midi pour éviter tout décalage de fuseau horaire
new ComponentMetadata('date', ['formats' => ['d/m/Y'], 'time' => 'noon']),
```

## Des lignes de natures différentes dans les mêmes données

Certaines sources mélangent plusieurs natures de lignes, par exemple une ligne d'en-tête suivie de ses lignes de détail.
Calculez la nature de chaque ligne dans un champ virtuel, puis laissez votre application regrouper les lignes à partir de
la destination de staging :

```php
new FieldMetadata('row_kind', new FieldSourceMetadata('Type'), steps: [
    new ComponentMetadata('map', ['map' => ['H' => 'header', 'D' => 'detail'], 'unknown' => 'error']),
]),
```

Un validateur de ligne peut ensuite exiger des valeurs selon la nature :

```php
new ComponentMetadata('required', ['fields' => ['quantity', 'unit_price'], 'when_field' => 'row_kind', 'when_value' => 'detail']),
```

## Des valeurs à construire

```php
// un libellé composé d'autres valeurs
new FieldMetadata('label', target: new FieldTargetMetadata('order', 'label'), steps: [
    new ComponentMetadata('template', ['template' => 'Order {reference} — {customer}']),
]),

// une valeur absente de la source
new FieldMetadata('currency', target: new FieldTargetMetadata('order', 'currency'), steps: [
    new ComponentMetadata('constant', ['value' => 'EUR']),
]),
```
