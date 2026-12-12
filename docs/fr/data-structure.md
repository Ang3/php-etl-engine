# Colonnes et structure des données

> 🇬🇧 [English version](../en/data-structure.md) · [← Cookbook](index.md)

Une **colonne** est une clé des lignes d'entrée, quelle que soit la source : un entête CSV, une propriété JSON, une colonne
SQL…

## Trouver les colonnes

Une source de champ liste les noms de colonne à chercher : la clé (`key`), puis les alias (`aliases`). Chaque candidat est
essayé dans l'ordre, d'abord par son nom exact, puis par son nom **normalisé** — ainsi `" ORDER  ID "`, `"Order ID"` et
`"order id"` correspondent.

Par défaut (`ColumnNormalizer`), les noms sont comparés :

- sans espaces superflus, espaces internes réduits, espaces Unicode et caractères invisibles traités ;
- sans tenir compte de la casse ;
- sans tenir compte des accents (`Numéro` correspond à `Numero`).

```php
use Ang3\Component\ETL\Column\ColumnNormalizer;

$engine = PipelineBuilder::create()
    // "_", "-" et "." comptent comme des espaces : "order_id" correspond à "Order ID"
    ->columnNormalizer(new ColumnNormalizer(separatorsAsSpaces: true))
    ->writer($writer)
    ->buildEngine();
```

| Option               | Défaut  | Description                                        |
|----------------------|---------|----------------------------------------------------|
| `caseSensitive`      | `false` | Comparaison sensible à la casse.                   |
| `ignoreAccents`      | `true`  | Comparaison insensible aux accents.                |
| `separatorsAsSpaces` | `false` | `_`, `-` et `.` comptent comme des espaces.        |

La même recherche s'applique partout où une colonne est lue par son nom : sources des champs, filtres et conditions de
ligne, validateurs, modèles (via la lecture « intelligente » du contexte).

**Une ambiguïté n'est jamais tranchée en silence** : quand un candidat correspond à plusieurs colonnes une fois normalisé
(par exemple `Name` et `NAME`), la valeur n'est pas lue et la ligne reçoit une erreur `ambiguous_column`.

Pour ne lire les colonnes que par leur nom exact, utilisez `->columnResolver(new DefaultColumnResolver())`.

## Valider la structure avant le traitement

Quand le dataset connaît ses colonnes avant ses lignes (`ColumnsAwareDatasetInterface`, par exemple l'entête d'un
fichier), le pipeline les confronte aux champs **avant la première ligne** :

```php
$dataset = Dataset::fromArrays($definition, $rows, firstSourceLineNumber: 2, columns: $columns);
```

| Violation                    | Gravité                                         | Signification                                                    |
|------------------------------|-------------------------------------------------|------------------------------------------------------------------|
| `missing_required_column`    | erreur                                          | Aucune colonne pour un champ obligatoire.                        |
| `missing_column`             | avertissement                                   | Aucune colonne pour un champ facultatif : sa valeur par défaut est utilisée. |
| `ambiguous_column`           | erreur                                          | Le champ correspond à plusieurs colonnes une fois normalisées.    |
| `duplicate_column`           | erreur si un champ l'utilise, sinon avertissement | La même colonne apparaît plusieurs fois.                       |
| `multiple_candidate_columns` | avertissement                                   | La clé et un alias sont tous deux présents : le premier est utilisé. |
| `unknown_column`             | avertissement (erreur avec `unknownColumnsAsErrors()`) | Une colonne utilisée par aucun champ.                     |
| `empty_column`               | avertissement                                   | Une colonne sans nom.                                            |

Les colonnes manquantes s'accompagnent d'une **suggestion**, la colonne inutilisée la plus proche : `No column found for
the field "reference" (expected "Order ID"). Did you mean "Ordr ID"?`. Les champs sans source ne sont jamais signalés
manquants (ils peuvent être calculés).

En cas d'erreur, l'exécution est interrompue avant la première ligne (étape `structure`, code `structure_violation`,
erreur de validation : le fournisseur des données peut la corriger) ; le writer n'est pas ouvert. Le détail est dans
`$report->structureReport()` : les violations et la colonne utilisée par chaque champ (`mapping`). Utilisez
`->failOnStructureErrors(false)` pour seulement les rapporter.

## Contrôler des données sans les traiter

Le validateur de structure s'utilise seul — par exemple pour donner un retour immédiat au moment où des données sont
soumises, avant de les traiter :

```php
$validator = PipelineBuilder::create()->getStructureValidator(); // même normalisation que le pipeline

$structure = $validator->validate($definition, $columns);

if ($structure->hasErrors()) {
    foreach ($structure->errors() as $violation) {
        // $violation->type, $violation->field, $violation->column, $violation->suggestion, $violation->message
    }
}
```

Suite : [Erreurs et rapport](errors-and-report.md)
