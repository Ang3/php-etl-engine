# Champs, sources et cibles

> 🇬🇧 [English version](../en/fields.md) · [← Cookbook](index.md)

Un champ est décrit par un `FieldMetadata` :

| Propriété   | Rôle                                                                                          |
|-------------|-----------------------------------------------------------------------------------------------|
| `reference` | Nom unique du champ, clé de la valeur dans la ligne de sortie.                                |
| `source`    | Où lire la valeur brute (`FieldSourceMetadata`). Facultatif.                                  |
| `target`    | Où va la valeur (`FieldTargetMetadata`). Facultatif : un champ sans cible est virtuel.        |
| `steps`     | Transformations nommées, dans l'ordre (`ComponentMetadata`). Facultatif.                      |
| `metadata`  | Informations libres pour votre application (libellé, aide, indications d'affichage…).         |

Les champs sont traités **dans leur ordre de déclaration** : un champ peut utiliser la valeur des champs déclarés avant lui.

## Sources

```php
new FieldSourceMetadata(
    key: 'Order ID',       // colonne d'entrée
    aliases: ['order_id'], // autres noms de colonne acceptés, essayés dans l'ordre
    default: null,         // valeur utilisée si aucune colonne n'est trouvée
    required: false,       // true : une colonne absente est une erreur (missing_required_field)
);
```

Sans source, c'est la colonne qui porte le nom de la référence du champ qui est lue. Les noms de colonne sont comparés
avec tolérance (casse, espaces, accents) : voir [Colonnes et structure des données](data-structure.md).

## Cibles et champs virtuels

`FieldTargetMetadata(subject, field)` indique à votre writer où va la valeur, par exemple `('order', 'amount')`. La
librairie ne l'interprète pas : c'est votre writer qui le fait.

Un champ **sans cible est virtuel** : il est calculé et disponible pour les champs suivants (ainsi que dans la ligne de
sortie), mais votre writer ne devrait pas l'enregistrer. Usages typiques : un type de ligne, une valeur intermédiaire.

```php
new FieldMetadata('row_type', source: new FieldSourceMetadata('Type'), steps: [
    new ComponentMetadata('map', ['map' => ['H' => 'header'], 'unknown' => 'default', 'default' => 'line']),
]),
```

## Étapes

Chaque étape désigne un transformer par son nom, avec des options :

```php
steps: [
    new ComponentMetadata('clean'),
    new ComponentMetadata('number', ['decimal_separator' => ',']),
    new ComponentMetadata('default', ['value' => 0]),
],
```

La sortie d'une étape est l'entrée de la suivante. Un champ sans étape garde sa valeur brute. Les options sont validées
avant la première ligne et résolues une seule fois.

## Valeurs invalides

Par défaut, un champ dont la valeur est invalide (une date illisible, un numéro de téléphone mal formé…) rend sa ligne
invalide. Sa politique `onInvalid` change ce comportement, champ par champ :

| `InvalidFieldPolicy` | La ligne                                    | Le champ                                                        |
|----------------------|---------------------------------------------|-----------------------------------------------------------------|
| `Error` (défaut)     | Invalide, l'erreur est rapportée.           | —                                                               |
| `Null`               | Reste valide, l'erreur devient un avertissement. | `null`.                                                    |
| `Keep`               | Reste valide, l'erreur devient un avertissement. | Sa dernière valeur valide : celle reçue par l'étape en échec (`null` si la source est illisible). |
| `Skip`               | Ignorée (motif `invalid_field`), l'erreur devient un avertissement. | —                                   |

```php
use Ang3\Component\ETL\Metadata\InvalidFieldPolicy;

// Un téléphone facultatif : un numéro mal formé est écarté, le contact est quand même importé
new FieldMetadata('phone', new FieldSourceMetadata('Phone'), steps: [
    new ComponentMetadata('clean'),
    new ComponentMetadata('phone', ['region' => 'FR']),
], onInvalid: InvalidFieldPolicy::Null);
```

- Tous les champs de la ligne sont quand même traités, pour rapporter toutes ses erreurs. Une erreur d'un autre champ
  (politique `Error`) rend la ligne invalide, quelles que soient les politiques des autres champs : les avertissements
  d'une ligne invalide ne sont pas rapportés, ses erreurs le sont.
- Seules les **erreurs de validation** (les données) suivent la politique. Les erreurs techniques (une exception
  inattendue, un bug) rendent toujours la ligne invalide.
- Les avertissements sont portés par la ligne (`ProcessedRow::$warnings`, que le writer peut enregistrer) et comptés par
  le rapport ([`warningCount()`, `warningCountsByCode()`…](errors-and-report.md#le-rapport)).

## Le contexte

Chaque composant reçoit le `ContextInterface` de la ligne en cours. Il donne accès à :

- `input()` / `getInput()` — la ligne d'entrée brute ;
- `output()` / `getOutput()` / `set()` — la ligne de sortie en construction ;
- `get()` / `has()` — une lecture « intelligente » : cache de la ligne, puis sortie, puis entrée — par son nom exact,
  sinon avec la [recherche tolérante des colonnes](data-structure.md) (ainsi `{reference}` dans un modèle lit la valeur
  traitée si elle existe, sinon la colonne brute, et un filtre de ligne trouve `Order ID` même si la colonne s'appelle
  `ORDER ID`) ;
- `remember()` / `recall()` — un cache propre à la ligne, par exemple pour une recherche coûteuse partagée par plusieurs champs ;
- `getOption()` — les [options d'exécution](getting-started.md#options-dexécution) ;
- `rowIndex()` / `sourceLineNumber()` — la position de la ligne, pour les rapports d'erreurs ;
- `dataset()` — le dataset traité.

Un nouveau contexte est créé pour chaque ligne et abandonné une fois la ligne écrite.

## Lignes et datasets

- `Definition` — les champs, [filtres et validateurs de ligne](row-rules.md) d'un dataset.
- `Dataset` — dataset prêt à l'emploi, à partir d'une `Definition` ou simplement d'une liste de champs, éventuellement
  avec ses colonnes (pour [valider sa structure](data-structure.md#valider-la-structure-avant-le-traitement)).
  `Dataset::fromArrays($definition, $rows, $firstSourceLineNumber)` transforme des tableaux simples en lignes
  positionnées, à la volée (un générateur reste lu en flux).
- `IndexedRowMetadata` — ligne d'entrée immuable, avec sa position et son numéro de ligne dans la source.
- `RowMetadata` — ligne modifiable, utilisée pour les lignes de sortie (implémente aussi `ArrayAccess`).
- `ArrayRowIterator` — itérateur de lignes en mémoire.
- Implémentez `DatasetInterface` pour lire votre propre source.

Suite : [Référence des transformers génériques](transformers.md)
