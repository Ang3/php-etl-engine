# Erreurs et rapport

> 🇬🇧 [English version](../en/errors-and-report.md) · [← Cookbook](index.md)

## Trois types d'échecs

| Échec                                    | Effet                                                                                       |
|------------------------------------------|---------------------------------------------------------------------------------------------|
| **Erreur de champ**                      | Jamais fatale. Chaque champ en échec produit une erreur ; la ligne est invalide mais quand même écrite. |
| **Erreur du writer**                     | Rapportée, le traitement continue — ou fatale avec `stopOnWriteError()`. Les échecs d'ouverture et de fermeture sont fatals. |
| **Erreur d'un observateur**              | Jamais fatale : rapportée comme une erreur technique, le traitement continue.               |
| **Erreur de configuration ou de dataset** | Fatale : configuration invalide (avant la première ligne), source de lignes défaillante.   |

## EtlError

Chaque échec devient un `EtlError` immuable :

| Propriété                               | Description                                                             |
|-----------------------------------------|-------------------------------------------------------------------------|
| `errorCode`                             | `EtlErrorCode`, par exemple `invalid_date`, `missing_required_field`.   |
| `type`                                  | `ErrorType::Validation` (les données) ou `ErrorType::Technical` (le moteur, la configuration, un bug). |
| `stage`                                 | `ErrorStage` : `configuration`, `field_resolution`, `field_transformation`, `row_filtering`, `row_validation`, `writing`, `pipeline`, `observer`. |
| `message`                               | Message en anglais, pour les journaux.                                  |
| `errorParameters`                       | Paramètres structurés (`field`, `value`, `expected`, `transformer`…).   |
| `appCode` / `appCodeParameters`         | Votre propre code, quand un composant en fournit un.                    |
| `field`, `rawValue`                     | Champ et valeur brute concernés.                                        |
| `rowIndex`, `sourceLineNumber`          | Position de la ligne.                                                   |

Construisez les messages destinés aux utilisateurs, traduits, à partir de `errorCode` + `errorParameters` (ou
`appCode`), pas à partir de `message`. Le `type` indique qui peut corriger : les erreurs de validation relèvent du
fournisseur des données, les erreurs techniques relèvent de vous.

## Le rapport

`EtlReport` est renvoyé par `Engine::process()` :

- compteurs : `processedRows()`, `validRows()`, `invalidRows()`, `skippedRows()`, `writtenRows()`, `errorCount()` ;
- `sampleErrors()` : les premières erreurs (100 par défaut), pour borner la mémoire ;
- `hasFatalError()` / `fatalError()` ;
- `configurationViolations()` : les violations quand la configuration était invalide.

Le rapport n'est pas un mécanisme de persistance : **enregistrez toutes les erreurs depuis votre writer** (chaque
`ProcessedRow` porte ses erreurs), par exemple dans la table de staging, pour construire des rapports de rejet complets.

```php
$report = $engine->process($dataset);

if ($report->hasFatalError()) {
    // rien, ou pas tout, n'a été traité : problème de configuration ou de source
}

$errorRate = $report->processedRows() > 0 ? $report->invalidRows() / $report->processedRows() : 0;
```

Suite : [Gros volumes](large-datasets.md)
