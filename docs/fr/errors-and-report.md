# Erreurs et rapport

> 🇬🇧 [English version](../en/errors-and-report.md) · [← Cookbook](index.md)

## Trois types d'échecs

| Échec                                    | Effet                                                                                       |
|------------------------------------------|---------------------------------------------------------------------------------------------|
| **Erreur de champ**                      | Jamais fatale. Chaque champ en échec produit une erreur ; la ligne est invalide mais quand même écrite — sauf si la [politique du champ](fields.md#valeurs-invalides) en fait un avertissement ou ignore la ligne. |
| **Erreur du writer**                     | Rapportée, le traitement continue — ou fatale avec `stopOnWriteError()`. Les échecs d'ouverture et de fermeture sont fatals. |
| **Erreur d'un observateur**              | Jamais fatale : rapportée comme une erreur technique, le traitement continue.               |
| **Erreur de configuration ou de dataset** | Fatale : configuration invalide (avant la première ligne), source de lignes défaillante.   |
| **Erreur de structure**                  | Fatale par défaut, avant la première ligne : colonnes obligatoires absentes ou ambiguës ([détails](data-structure.md)). |

## EtlError

Chaque échec devient un `EtlError` immuable :

| Propriété                               | Description                                                             |
|-----------------------------------------|-------------------------------------------------------------------------|
| `errorCode`                             | `EtlErrorCode`, par exemple `invalid_date`, `missing_required_field`.   |
| `type`                                  | `ErrorType::Validation` (les données) ou `ErrorType::Technical` (le moteur, la configuration, un bug). |
| `stage`                                 | `ErrorStage` : `configuration`, `structure`, `field_resolution`, `field_transformation`, `row_filtering`, `row_validation`, `writing`, `pipeline`, `observer`. |
| `message`                               | Message en anglais, pour les journaux.                                  |
| `errorParameters`                       | Paramètres structurés (`field`, `value`, `expected`, `transformer`…).   |
| `appCode` / `appCodeParameters`         | Votre propre code, quand un composant en fournit un.                    |
| `field`, `rawValue`                     | Champ et valeur brute concernés.                                        |
| `rowIndex`, `sourceLineNumber`          | Position de la ligne.                                                   |

Construisez les messages destinés aux utilisateurs, traduits, à partir de `errorCode` + `errorParameters` (ou
`appCode`), pas à partir de `message`. Le `type` indique qui peut corriger : les erreurs de validation relèvent du
fournisseur des données, les erreurs techniques relèvent de vous.

## Le rapport

`EtlReport` est renvoyé par `Engine::process()`. Chaque compteur est borné par le nombre de codes, de champs ou de motifs
distincts — jamais par le nombre de lignes.

| Méthode                        | Contenu                                                                            |
|--------------------------------|------------------------------------------------------------------------------------|
| `processedRows()`              | Lignes lues depuis la source.                                                      |
| `validRows()` / `invalidRows()` / `skippedRows()` | Lignes par statut.                                              |
| `writtenRows()`                | Lignes acceptées par le writer (un writer par lots ne les a peut-être pas encore écrites). |
| `invalidRatio()`               | Part des lignes invalides parmi les lignes non ignorées, entre 0 et 1.             |
| `errorCount()`                 | Nombre d'erreurs (une ligne peut en avoir plusieurs).                              |
| `errorCountsByCode()`          | Erreurs par code, par exemple `['invalid_date' => 12, 'invalid_number' => 3]`.     |
| `errorCountsByField()`         | Erreurs par champ, pour les erreurs liées à un champ.                              |
| `errorCountsByStage()`         | Erreurs par étape.                                                                 |
| `errorCountsByType()`          | Erreurs par type : `validation` (les données) et `technical`.                      |
| `errorCountsByAppCode()`       | Erreurs par code applicatif, pour les erreurs qui en portent un.                   |
| `invalidRowCountsByCode()`     | Lignes invalides par code : une ligne compte une fois par code distinct.           |
| `skippedRowCountsByReason()`   | Lignes ignorées par code de motif.                                                 |
| `sampleErrors()`               | Les premières erreurs (100 par défaut : `new EtlReport(maxSampleErrors: ...)`).    |
| `warningCount()` / `rowsWithWarnings()` | Avertissements : erreurs de champs qui n'ont pas invalidé leur ligne ([politiques](fields.md#valeurs-invalides)), et lignes concernées. |
| `warningCountsByCode()` / `warningCountsByField()` | Avertissements par code et par champ.                  |
| `sampleWarnings()`             | Les premiers avertissements, plafonnés comme les erreurs.                          |
| `hasFatalError()` / `fatalError()` | Si l'exécution a été interrompue, et pourquoi.                                 |
| `configurationViolations()`    | Les violations quand la configuration était invalide.                              |
| `structureReport()`            | La [validation de structure](data-structure.md), quand les colonnes étaient connues. |
| `startedAt()` / `finishedAt()` / `duration()` | Début et fin de l'exécution, sa durée en secondes.                  |

Le rapport n'est pas un mécanisme de persistance : **enregistrez toutes les erreurs depuis votre writer** (chaque
`ProcessedRow` porte ses erreurs), par exemple dans la table de staging, pour construire des rapports de rejet complets.

De même pour les avertissements (`ProcessedRow::$warnings`).

### Décider de la suite d'une exécution

```php
$report = $engine->process($dataset);

if ($report->hasFatalError()) {
    // rien, ou pas tout, n'a été traité : problème de configuration, de source ou de writer
} elseif (($report->errorCountsByType()['technical'] ?? 0) > 0) {
    // un composant a échoué : à analyser avant d'aller plus loin
} elseif ($report->invalidRatio() > 0.05) {
    // trop de lignes invalides (plus de 5 %) : rejeter le fichier, avec le détail par code
    $details = $report->invalidRowCountsByCode(); // par exemple ['invalid_date' => 120, 'missing_required_field' => 8]
} else {
    // acceptable : les lignes invalides sont écartées, les lignes valides poursuivent
}
```

Suite : [Gros volumes](large-datasets.md)
