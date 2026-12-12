# Filtres et validateurs de ligne

> 🇬🇧 [English version](../en/row-rules.md) · [← Cookbook](index.md)

Les champs travaillent valeur par valeur. Les règles de ligne travaillent sur une ligne entière — **une ligne à la fois** :
les règles portant sur plusieurs lignes (doublons, totaux…) relèvent de votre application, à partir de la destination de
staging.

Elles sont déclarées dans la `Definition`, à côté des champs :

```php
use Ang3\Component\ETL\Contract\Enum\FilterPhase;
use Ang3\Component\ETL\Definition\Definition;
use Ang3\Component\ETL\Metadata\ComponentMetadata;
use Ang3\Component\ETL\Metadata\RowFilterMetadata;

$definition = new Definition(
    fields: $fields,
    filters: [
        RowFilterMetadata::create('blank_row'),
        RowFilterMetadata::create('value', ['field' => 'Label', 'operator' => 'equals', 'value' => 'total', 'code' => 'total_line']),
        RowFilterMetadata::create('value', ['field' => 'amount', 'operator' => 'equals', 'value' => 0], FilterPhase::AfterFields),
    ],
    validators: [
        new ComponentMetadata('at_least_one', ['fields' => ['email', 'phone']]),
        new ComponentMetadata('compare', ['left' => 'due_at', 'operator' => 'gte', 'right' => 'ordered_at']),
    ],
);

$dataset = Dataset::fromArrays($definition, $rows);
```

## Ordre de traitement

```
filtres "before_fields" ─► champs ─► filtres "after_fields" ─► validateurs ─► writer
```

Chaque étape ne s'exécute que si les précédentes n'ont ni ignoré la ligne, ni échoué :

- les **filtres après les champs** et les **validateurs** ne s'exécutent que si tous les champs sont valides (sinon, une
  valeur mal formée produirait des erreurs en cascade trompeuses) ;
- tous les validateurs s'exécutent, pour que toutes les règles enfreintes d'une ligne soient rapportées en une fois.

## Filtres

Un filtre **ignore** une ligne : la ligne n'est ni valide ni invalide, elle prend le statut `skipped`, est comptée à part
(`EtlReport::skippedRows()`) et est quand même transmise au writer, avec son motif (`ProcessedRow::$skipReason` : code,
message, paramètres, nom du filtre).

| Phase           | Lit                      | Usage                                                                     |
|-----------------|--------------------------|---------------------------------------------------------------------------|
| `BeforeFields`  | l'entrée brute           | les lignes qui ne suivent pas le format : lignes vides, totaux, entêtes répétés |
| `AfterFields`   | les valeurs normalisées  | les exclusions métier : montants nuls, éléments annulés…                  |

Le premier filtre qui ignore la ligne l'emporte. Un filtre qui lève une exception rend la ligne invalide (étape `row_filtering`).

### blank_row

Ignore les lignes dont toutes les valeurs sont vides (vides ou uniquement des espaces, espaces Unicode compris).

| Option    | Type         | Défaut | Description                                                       |
|-----------|--------------|--------|-------------------------------------------------------------------|
| `columns` | list<string> | `[]`   | Colonnes d'entrée à contrôler (toutes les colonnes par défaut).   |

### value

Ignore les lignes qui remplissent une [condition](#conditions).

| Option      | Type         | Défaut           | Description                          |
|-------------|--------------|------------------|--------------------------------------|
| *condition* |              |                  | Voir les [conditions](#conditions).  |
| `code`      | string       | `filtered_value` | Code du motif d'exclusion.           |
| `message`   | string\|null | `null`           | Message du motif d'exclusion.        |

## Validateurs

Un validateur contrôle une règle portant sur plusieurs valeurs de la ligne. Une règle enfreinte est une erreur de
validation (code `row_validation_failed`, étape `row_validation`), avec le `validator` et les champs concernés (`fields`)
dans ses paramètres.

### required

Chaque champ listé doit être renseigné — éventuellement seulement quand une [condition](#conditions) préfixée par `when_`
est remplie.

| Option      | Type         | Défaut        | Description                                      |
|-------------|--------------|---------------|--------------------------------------------------|
| `fields`    | list<string> | *obligatoire* | Champs qui doivent être renseignés.              |
| `when_*`    |              |               | Condition facultative (`when_field`, `when_operator`, `when_value`…). |

```php
// La raison sociale est obligatoire pour les sociétés et les associations
new ComponentMetadata('required', [
    'fields' => ['company_name'],
    'when_field' => 'customer_type',
    'when_operator' => 'in',
    'when_values' => ['company', 'association'],
]),
```

### at_least_one

| Option   | Type         | Défaut        | Description                                  |
|----------|--------------|---------------|----------------------------------------------|
| `fields` | list<string> | *obligatoire* | Au moins deux champs.                        |
| `min`    | int          | `1`           | Nombre minimal de champs renseignés.         |

### compare

Compare une valeur à une autre valeur de la ligne ou à une valeur fixe. Les nombres, les dates (`DateTimeInterface`) et
les chaînes se comparent ; comparer des valeurs de natures différentes est une erreur technique (une erreur de configuration).

| Option          | Type         | Défaut        | Description                                              |
|-----------------|--------------|---------------|----------------------------------------------------------|
| `left`          | string       | *obligatoire* | Champ comparé.                                           |
| `operator`      | string       | *obligatoire* | `lt`, `lte`, `gt`, `gte`, `eq` ou `neq`.                 |
| `right`         | string\|null | `null`        | Champ auquel il est comparé…                             |
| `value`         | mixed        | `null`        | …ou valeur fixe à laquelle il est comparé.               |
| `allow_missing` | bool         | `true`        | Ignorer la règle quand une valeur est absente.           |

## Conditions

Le filtre `value` et le validateur `required` (préfixées par `when_`) partagent ces options :

| Option           | Type         | Défaut        | Description                                                                          |
|------------------|--------------|---------------|--------------------------------------------------------------------------------------|
| `field`          | string       | *obligatoire* | N'importe quelle clé du contexte : un champ traité, sinon une colonne brute de l'entrée. |
| `operator`       | string       | `equals`      | `equals`, `not_equals`, `in`, `not_in`, `empty`, `not_empty` ou `matches`.           |
| `value`          | mixed        | `null`        | Valeur comparée (`equals`, `not_equals`).                                            |
| `values`         | list         | `[]`          | Valeurs comparées (`in`, `not_in`).                                                  |
| `pattern`        | string\|null | `null`        | Expression régulière (`matches`).                                                    |
| `case_sensitive` | bool         | `false`       | Comparaison sensible à la casse.                                                     |
| `ignore_accents` | bool         | `false`       | Comparaison insensible aux accents.                                                  |

Les valeurs sont comparées sous forme de chaînes sans espaces superflus, espaces internes réduits (nombres et dates compris). Une valeur absente est
vide et n'est jamais égale à quoi que ce soit.

## Filtres et validateurs sur mesure

Implémentez `RowFilterInterface` (renvoyez un `SkipReason`, ou null pour garder la ligne) ou `RowValidatorInterface`
(levez une `RowValidationException`), puis enregistrez-les :

```php
$engine = PipelineBuilder::create()
    ->addRowFilter(new MyFilter())
    ->addRowValidator(new MyValidator())
    ->writer($writer)
    ->buildEngine();
```

Comme les transformers, ils sont nommés, configurés par un schéma d'options validé avant la première ligne, et sans état.

Suite : [Writers et observateurs](writers-and-observers.md)
