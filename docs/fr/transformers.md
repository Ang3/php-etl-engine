# Référence des transformers génériques

> 🇬🇧 [English version](../en/transformers.md) · [← Cookbook](index.md)

Le moteur fournit les transformers qui reposent sur la **ligne** ou sur la **configuration**. `PipelineBuilder` les
enregistre par défaut ; en dehors du builder, utilisez `GenericTransformers::registry()` ou `GenericTransformers::all()`.

| Nom                     | Rôle                                       |
|-------------------------|--------------------------------------------|
| [`default`](#default)   | Remplacer une valeur manquante             |
| [`constant`](#constant) | Valeur fixe                                |
| [`coalesce`](#coalesce) | Première valeur renseignée parmi plusieurs |
| [`template`](#template) | Composer un texte à partir d'autres valeurs |

Les autres transformations — nettoyer, analyser et valider les valeurs — sont des transformers enregistrés sur le
builder : les vôtres ([transformers sur mesure](custom-transformers.md)), ou ceux des [bridges](#bridges).

---

## default

| Option  | Type   | Défaut        | Description                                                                          |
|---------|--------|---------------|--------------------------------------------------------------------------------------|
| `value` | mixed  | *obligatoire* | Valeur renvoyée quand l'entrée est manquante.                                        |
| `when`  | string | `empty`       | `null` (null seulement), `empty` (null, `""` ou `[]`) ou `blank` (vide ou uniquement des espaces). |

## constant

| Option  | Type  | Défaut        | Description                                          |
|---------|-------|---------------|------------------------------------------------------|
| `value` | mixed | *obligatoire* | Valeur toujours renvoyée, quelle que soit l'entrée.  |

Usage typique : une valeur absente de la source (une devise, un mode de paiement…).

## coalesce

Renvoie la première valeur renseignée parmi la valeur de l'étape et d'autres valeurs de la ligne — par exemple le premier
numéro de téléphone parmi plusieurs colonnes. Contrairement aux alias d'une source (la première colonne existante), les
valeurs vides sont ignorées.

| Option          | Type         | Défaut        | Description                                                         |
|-----------------|--------------|---------------|---------------------------------------------------------------------|
| `fields`        | list<string> | *obligatoire* | Autres valeurs : un champ traité, sinon une colonne brute de l'entrée. |
| `include_value` | bool         | `true`        | Considérer d'abord la valeur de l'étape.                            |

## template

Compose un texte à partir d'autres valeurs de la ligne.

| Option                | Type   | Défaut        | Description                                                                   |
|-----------------------|--------|---------------|-------------------------------------------------------------------------------|
| `template`            | string | *obligatoire* | Par exemple `"{last_name} {first_name}"`, `"Commande {reference}"`.            |
| `missing`             | string | `empty`       | Valeur nulle ou absente : `empty`, `keep` (le marqueur reste) ou `error`.     |
| `date_format`         | string | `Y-m-d`       | Format des valeurs date.                                                      |
| `trim`                | bool   | `true`        | Retirer les espaces du résultat.                                              |
| `collapse_whitespace` | bool   | `true`        | Réduire les espaces multiples du résultat.                                    |
| `empty_to_null`       | bool   | `true`        | Renvoyer null pour un résultat vide.                                          |

Un marqueur désigne n'importe quelle clé du contexte : un champ traité avant (sortie), sinon une colonne brute de l'entrée
— les noms peuvent contenir des espaces ou des accents (`{Customer number}`). `{@value}` est la valeur reçue par l'étape.
Utilisez `{` et `}` pour des accolades littérales.

Erreurs : `missing_template_value`, `unsupported_field_value`.

## Normaliseurs comme transformers

`ang3/php-etl-normalizer-transformer` fait des transformers des normaliseurs de
[ang3/php-normalizer](https://github.com/Ang3/php-normalizer) — une bibliothèque autonome, utilisable sans le moteur :

```php
use Ang3\Component\ETL\Bridge\Normalizer\NormalizerTransformers;
use Ang3\Component\Normalizer\Phone\PhoneNormalizer;

// Les normaliseurs génériques (clean, case, number, date, boolean, email, iban, map, split…), et d'autres par nom
NormalizerTransformers::register($builder, ['phone' => PhoneNormalizer::class]);

new ComponentMetadata('number', ['decimal_separator' => ',', 'precision' => 2, 'rounding' => 'half_up']);
```

Les options d'une étape sont les paramètres du constructeur du normaliseur, en snake case (`decimal_separator` pour
`$decimalSeparator`), les enums prenant leurs valeurs (`half_up` pour `Rounding::HalfUp`). Elles sont contrôlées avant la
première ligne, normaliseur compris. `parameters_from_fields` lit des paramètres sur chaque ligne, par exemple
`{"currency": "currency_code"}`.

Les erreurs des normaliseurs gardent leur code quand le moteur le connaît (`invalid_number`, `invalid_date`…), sinon
elles sont des `invalid_field_value` avec le détail `normalizer_code`.

## Bridges

| Paquet                                    | Fournit                                                                                    |
|-------------------------------------------|--------------------------------------------------------------------------------------------|
| `ang3/php-etl-normalizer-transformer`     | Les normaliseurs comme transformers (ci-dessus)                                            |
| `ang3/php-etl-validator-transformer`      | La validation avec n'importe quelle contrainte Symfony (registre `Iban`, `Bic`, `Isbn`, `Luhn`…) |

Suite : [Transformers sur mesure et préréglages](custom-transformers.md)
