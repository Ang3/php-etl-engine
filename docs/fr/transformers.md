# Référence des transformers génériques

> 🇬🇧 [English version](../en/transformers.md) · [← Cookbook](index.md)

La librairie fournit des transformers génériques, sans dépendance. `PipelineBuilder` les enregistre par défaut ; en dehors
du builder, utilisez `GenericTransformers::registry()` ou `GenericTransformers::all()`.

Sauf mention contraire, **une valeur null est renvoyée telle quelle**, et les erreurs sont des erreurs de validation
portant un code dédié et des paramètres structurés (`transformer`, `value`, `expected`…).

| Nom                               | Rôle                                                 |
|-----------------------------------|------------------------------------------------------|
| [`clean`](#clean)                 | Nettoyer un texte                                    |
| [`case`](#case)                   | Changer la casse                                     |
| [`default`](#default)             | Remplacer une valeur manquante                       |
| [`constant`](#constant)           | Valeur fixe                                          |
| [`map`](#map)                     | Table de correspondance                              |
| [`regex_extract`](#regex_extract) | Extraire une partie avec une expression régulière    |
| [`regex_replace`](#regex_replace) | Remplacer avec une expression régulière              |
| [`number`](#number)               | Lire un nombre (exact, toutes notations)             |
| [`boolean`](#boolean)             | Lire un booléen                                      |
| [`date`](#date)                   | Lire une date, une date-heure ou une heure           |
| [`template`](#template)           | Composer un texte à partir d'autres valeurs          |

---

## clean

Convertit les scalaires et les objets `Stringable` en chaîne, puis les nettoie.

| Option                       | Type         | Défaut             | Description                                                                         |
|------------------------------|--------------|--------------------|-------------------------------------------------------------------------------------|
| `invalid_utf8`               | string       | `convert`          | Valeur qui n'est pas en UTF-8 valide : `convert` (depuis `source_encoding`), `strip` (octets invalides retirés) ou `keep`. |
| `source_encoding`            | string       | `Windows-1252`     | Encodage des valeurs invalides à convertir.                                         |
| `trim`                       | bool         | `true`             | Retirer les espaces en début et fin.                                                |
| `characters`                 | string       | `" \t\n\r\0\x0B"`  | Caractères retirés par `trim`.                                                      |
| `unicode_spaces`             | bool         | `true`             | Remplacer les espaces Unicode (insécable, fine…) par des espaces simples et retirer les caractères invisibles (largeur nulle, BOM, trait d'union conditionnel). |
| `normalize_punctuation`      | bool         | `false`            | Remplacer les guillemets, tirets, signes moins et points de suspension typographiques par leur équivalent simple. |
| `remove_control_characters`  | bool         | `false`            | Retirer les caractères de contrôle (tabulations et retours à la ligne conservés).   |
| `remove_line_breaks`         | bool         | `false`            | Remplacer les retours à la ligne par des espaces.                                   |
| `collapse_whitespace`        | bool         | `false`            | Remplacer toute suite d'espaces par un seul espace.                                 |
| `strip_leading_apostrophe`   | bool         | `false`            | Retirer l'apostrophe que les tableurs placent devant les valeurs gardées en texte (`'0123`). |
| `null_values`                | list<string> | `[]`               | Valeurs signifiant « pas de valeur » (par exemple `["N/A", "NULL", "-"]`), renvoyées en null. |
| `null_values_case_sensitive` | bool         | `false`            | Comparaison sensible à la casse pour ces valeurs.                                   |
| `empty_to_null`              | bool         | `true`             | Renvoyer null pour un résultat vide.                                                |

Erreurs : `unsupported_field_value` pour les tableaux et les objets.

## case

| Option             | Type   | Défaut          | Description                                                                          |
|--------------------|--------|-----------------|--------------------------------------------------------------------------------------|
| `mode`             | string | *obligatoire*   | `upper`, `lower`, `title`, `sentence` (minuscules puis première lettre en majuscule) ou `capitalize` (première lettre seulement). |
| `title_delimiters` | string | `" \t-'’"`      | Caractères après lesquels une lettre passe en majuscule en mode `title`.             |

`"JEAN-PIERRE d'ORMESSON"` en mode `title` donne `"Jean-Pierre D'Ormesson"`. Gère les caractères accentués si
`ext-mbstring` est chargée.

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

## map

| Option           | Type   | Défaut        | Description                                                                  |
|------------------|--------|---------------|------------------------------------------------------------------------------|
| `map`            | map    | *obligatoire* | Table de correspondance, valeur source → valeur cible.                       |
| `unknown`        | string | `error`       | Valeur absente de la table : `error`, `pass` (inchangée), `default` ou `null`. |
| `default`        | mixed  | `null`        | Valeur renvoyée quand `unknown` vaut `default`.                              |
| `case_sensitive` | bool   | `false`       | Comparaison sensible à la casse.                                             |
| `trim`           | bool   | `true`        | Retirer les espaces (et réduire les espaces internes) avant de comparer.     |
| `ignore_accents` | bool   | `false`       | Comparaison insensible aux accents (`Detail` correspond à `Détail`).         |

Les clés sont comparées en tant que chaînes. Erreurs : `unmapped_value`.

## regex_extract

| Option          | Type       | Défaut        | Description                                                          |
|-----------------|------------|---------------|----------------------------------------------------------------------|
| `pattern`       | string     | *obligatoire* | Expression régulière, contrôlée avant le traitement.                 |
| `group`         | int/string | `0`           | Position ou nom du groupe capturant (0 : toute la correspondance).   |
| `on_no_match`   | string     | `error`       | `error`, `null` ou `pass` (inchangée).                               |
| `trim`          | bool       | `true`        | Retirer les espaces de la valeur extraite.                           |
| `empty_to_null` | bool       | `true`        | Renvoyer null pour une extraction vide.                              |

```php
// "75001 PARIS" → "75001"
new ComponentMetadata('regex_extract', ['pattern' => '/^\s*(\d{5})/', 'group' => 1]),
```

Erreurs : `pattern_mismatch`.

## regex_replace

| Option        | Type   | Défaut        | Description                                              |
|---------------|--------|---------------|----------------------------------------------------------|
| `pattern`     | string | *obligatoire* | Expression régulière, contrôlée avant le traitement.     |
| `replacement` | string | `""`          | Remplacement, peut utiliser `$1`, `${name}`…             |
| `limit`       | int    | `-1`          | Nombre maximal de remplacements (-1 : sans limite).      |

## number

Lit un nombre écrit dans n'importe quelle notation courante. **Les calculs se font sur les chiffres, jamais en passant
par un flottant** : `"19,99"` avec 2 unités mineures donne toujours `1999`.

| Option                   | Type         | Défaut  | Description                                                                                          |
|--------------------------|--------------|---------|------------------------------------------------------------------------------------------------------|
| `decimal_separator`      | string       | `.`     | `.`, `,` ou `auto` (voir ci-dessous).                                                                |
| `thousands_separators`   | list<string> | `[]`    | Caractères retirés du nombre, par exemple `[","]` ou `["'"]`.                                         |
| `strip_whitespace`       | bool         | `true`  | Retirer tous les espaces, Unicode compris (`"1 234"`).                                               |
| `strip_currency_symbols` | bool         | `true`  | Retirer €, $, £, ¥…                                                                                 |
| `currency_codes`         | list<string> | EUR, USD, GBP… | Codes ISO retirés avant ou après le nombre (`EUR 12`, `12 eur`) ; `[]` pour les conserver.  |
| `strip_characters`       | list<string> | `[]`    | Autres caractères à retirer, par exemple `["%"]`.                                                    |
| `allow_leading_plus`     | bool         | `true`  | Accepter `+12`.                                                                                      |
| `allow_trailing_minus`   | bool         | `true`  | Accepter `12-` (négatif).                                                                            |
| `allow_parentheses`      | bool         | `true`  | Accepter `(12)` (négatif, notation comptable).                                                       |
| `allow_negative`         | bool         | `true`  | Refuser les nombres négatifs si false.                                                               |
| `allow_exponent`         | bool         | `false` | Accepter `1.5E3`.                                                                                    |
| `input_scale`            | int          | `0`     | Nombre de décimales implicites de l'entrée : avec 2, `"1999"` vaut 19,99.                            |
| `minor_units`            | int\|null    | `null`  | Renvoyer un entier en unités mineures : avec 2, `"19,99"` donne `1999`.                              |
| `precision`              | int\|null    | `null`  | Nombre de décimales du résultat.                                                                     |
| `rounding`               | string       | `error` | Quand des chiffres doivent être supprimés : `error`, `half_up` (demi à l'opposé de zéro), `half_even`, `down` (vers zéro), `up` (à l'opposé de zéro). |
| `output`                 | string       | `auto`  | `auto` (entier sans décimale, flottant sinon), `int`, `float` ou `string` (chaîne décimale exacte). Ignoré avec `minor_units`. |
| `min` / `max`            | number\|null | `null`  | Bornes de la valeur lue (en unités principales).                                                     |

Séparateur décimal `auto` : si `.` et `,` sont tous deux présents, le dernier est le séparateur décimal (`1.234,56`) ; un
séparateur unique présent plusieurs fois est un séparateur de milliers (`1.234.567`), présent une seule fois il est
décimal (`12,5` — donc `1,234` vaut 1,234 : préférez un séparateur explicite quand vous le connaissez).

Les signes moins et tirets typographiques (`−12`, `– 12`) sont lus comme des signes moins, les apostrophes typographiques
comme des apostrophes, et une valeur qui n'est pas en UTF-8 valide est lue en Windows-1252.

Une valeur vide donne null ; une valeur faite uniquement de décorations (`EUR`, `€`) est invalide. Erreurs :
`invalid_number` (avec `expected`, `min`, `max` ou `decimals` dans les paramètres).

```php
// "1 234,50 €" → 123450 (centimes)
new ComponentMetadata('number', ['decimal_separator' => ',', 'minor_units' => 2]),
// "1999" (centimes dans le fichier) → 19.99
new ComponentMetadata('number', ['input_scale' => 2]),
// "2.345" → 2.35
new ComponentMetadata('number', ['precision' => 2, 'rounding' => 'half_up']),
```

## boolean

| Option           | Type         | Défaut                               | Description                                          |
|------------------|--------------|--------------------------------------|------------------------------------------------------|
| `true_values`    | list<string> | `["1", "true", "yes", "y", "on"]`    | Valeurs lues comme vraies.                           |
| `false_values`   | list<string> | `["0", "false", "no", "n", "off"]`   | Valeurs lues comme fausses.                          |
| `case_sensitive` | bool         | `false`                              | Comparaison sensible à la casse.                     |
| `ignore_accents` | bool         | `false`                              | Comparaison insensible aux accents.                  |
| `empty`          | string       | `null`                               | Valeur vide : `null`, `false` ou `error`.            |
| `unknown`        | string       | `error`                              | Valeur inconnue : `error`, `null` ou `false`.        |

Les booléens sont renvoyés tels quels. Erreurs : `invalid_boolean`.

## date

Lit des dates et des dates-heures. Renvoie un `DateTimeImmutable` par défaut.

| Option               | Type         | Défaut     | Description                                                                                          |
|----------------------|--------------|------------|------------------------------------------------------------------------------------------------------|
| `formats`            | list<string> | `[]`       | Formats de date PHP essayés dans l'ordre, avec ou sans heure : `d/m/Y`, `d/m/Y H:i`, `d/m/Y H:i:s`, `Y-m-d\TH:i:sP`, `Ymd`, `d.m.y`, `j F Y`… |
| `timezone`           | string       | `UTC`      | Fuseau horaire des valeurs sans décalage explicite.                                                  |
| `output_timezone`    | string\|null | `null`     | Fuseau horaire vers lequel le résultat est converti.                                                 |
| `time`               | string       | `keep`     | Forcer l'heure : `keep`, `start_of_day`, `end_of_day`, `noon` ou `HH:MM[:SS]`.                       |
| `strict`             | bool         | `true`     | Refuser les dates débordantes (`31/02/2024`, `15/13/2024`).                                          |
| `replacements`       | map          | `{}`       | Remplacements insensibles à la casse appliqués d'abord, par exemple les mois en français `{"janvier": "January"}`. |
| `native_fallback`    | bool         | `false`    | Essayer en dernier l'analyse libre de PHP (`"2024-01-15 10:00"`, `"next monday"`).                   |
| `spreadsheet_serial` | string\|null | `null`     | Lire les nombres comme des numéros de série de tableur : `1900` (Excel par défaut) ou `1904` (anciens classeurs Mac). La partie décimale est l'heure. |
| `min` / `max`        | string\|null | `null`     | Bornes, toute date comprise par PHP (`"1900-01-01"`, `"+10 years"`).                                 |
| `output`             | string       | `datetime` | `datetime` (`DateTimeImmutable`), `string` ou `timestamp`.                                           |
| `output_format`      | string       | ATOM       | Format de la sortie `string`.                                                                        |

Bon à savoir :

- Les valeurs sont nettoyées avant l'analyse : octets UTF-8 invalides, espaces Unicode et caractères invisibles, tirets
  typographiques, espaces répétés, espaces autour des séparateurs entre chiffres (`15 / 01 / 2024`).
- Les parties absentes d'un format sont **remises à zéro** : `15/01/2024` avec `d/m/Y` donne `2024-01-15 00:00:00`, jamais
  l'heure courante.
- Les entiers sont lus comme des chaînes (`20240115` avec `Ymd`), sauf si `spreadsheet_serial` est renseigné.
- Les valeurs `DateTimeInterface` sont utilisées telles quelles (utile quand un lecteur de tableur renvoie déjà des dates).
- `time` est appliqué après la conversion vers `output_timezone`.

Une valeur vide donne null. Erreurs : `invalid_date` (avec les formats attendus `expected`, `min` ou `max` dans les paramètres).

```php
// "15/01/2024" ou "15/01/2024 14:30", heure de Paris
new ComponentMetadata('date', ['formats' => ['d/m/Y H:i', 'd/m/Y'], 'timezone' => 'Europe/Paris']),
// cellule Excel exportée en nombre : 45306.75 → 2024-01-15 18:00
new ComponentMetadata('date', ['spreadsheet_serial' => '1900']),
```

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
Utilisez `{{` et `}}` pour des accolades littérales.

Erreurs : `missing_template_value`, `unsupported_field_value`.

## Données sales

Les fichiers venant de tiers sont rarement propres. Les transformers sont conçus pour cela :

- **Encodages** : `clean` convertit les valeurs qui ne sont pas en UTF-8 valide (Windows-1252 par défaut) ; `number` et
  `date` les lisent aussi.
- **Caractères invisibles** : les espaces de largeur nulle, les BOM et les traits d'union conditionnels sont retirés ; les
  espaces Unicode (insécable, fine…) deviennent des espaces simples — partout, pas seulement dans `clean`.
- **Typographie** : les signes moins, tirets et apostrophes typographiques sont compris par `number` et `date` ; `clean`
  peut les normaliser (`normalize_punctuation`).
- **Décorations** : les symboles et codes de devise, les espaces, les signes pourcentage (`strip_characters`) sont retirés
  des nombres, mais une valeur faite uniquement de décorations est signalée invalide au lieu de devenir null en silence.
- **Tableurs** : dates en numéro de série (`date`, `spreadsheet_serial`), marqueurs de texte (`clean`,
  `strip_leading_apostrophe`).
- **Casse, accents et espacement** : `map`, `boolean` et les conditions de ligne comparent des valeurs sans espaces
  superflus, espaces internes réduits, sans tenir compte de la casse, et des accents sur demande (`ignore_accents`).
- **Marqueurs de vide** : `clean` transforme `N/A`, `NULL`, `-`… en null (`null_values`).

Un champ texte commence en général par `clean` ; un montant, par `clean` puis `number`, enregistré comme
[préréglage](custom-transformers.md#préréglages-avec-chaintransformer) pour le réutiliser.

Suite : [Transformers sur mesure et préréglages](custom-transformers.md)
