# PHP ETL Engine — Cookbook

> 🇬🇧 [English version](../en/index.md)

PHP ETL Engine **normalise des données ligne à ligne** pour qu'un writer les enregistre dans une destination
intermédiaire (typiquement une table temporaire, dite « de staging »). Pour chaque ligne source, il produit une ligne
normalisée et typée, un statut et des erreurs exploitables.

La suite — regrouper des lignes, appliquer des règles portant sur plusieurs lignes, rapprocher avec des données
existantes, intégrer définitivement — relève de votre application, à partir de la destination de staging.

## Fonctionnement

```
Dataset (définition : champs, filtres, validateurs + lignes lues en flux)
   │
   ▼
Validation de la configuration ── invalide ? ──► erreur fatale, aucune ligne traitée
   │
   ▼
Validation de la structure (colonnes connues) ── erreurs ? ──► erreur fatale, aucune ligne traitée
   │
   ▼
Ouverture du writer (writers à cycle de vie)
   │
   ▼  pour chaque ligne, une à la fois
Filtres de ligne (entrée brute) ─► ignorée ?
   │
   ▼
Traitement des champs : résolution de la valeur brute ─► exécution des étapes nommées (transformers)
   │
   ▼
Filtres de ligne (valeurs normalisées) ─► validateurs de ligne
   │
   ▼
ProcessedRow (entrée, sortie, statut, erreurs) ─► Writer ─► observateurs notifiés
   │
   ▼
Fermeture du writer (toujours, une fois ouvert)
   │
   ▼
EtlReport (compteurs, échantillon d'erreurs, erreur fatale)
```

- Un **champ** indique d'où vient sa valeur (`source`), comment elle est transformée (`steps`) et où elle va (`target`).
- Une **étape** désigne un **transformer** par son nom, avec des options. Les transformers sont enregistrés dans un registre.
- Les erreurs n'arrêtent jamais le traitement : chaque champ en échec produit une erreur, la ligne est marquée invalide et
  quand même transmise au writer, qui décide quoi en faire.
- La configuration (transformers inconnus, options invalides…) est validée **avant la première ligne**.

## Sommaire

1. [Démarrage](getting-started.md)
2. [Champs, sources et cibles](fields.md)
3. [Référence des transformers génériques](transformers.md)
4. [Transformers sur mesure et préréglages](custom-transformers.md)
5. [Filtres et validateurs de ligne](row-rules.md)
6. [Writers et observateurs](writers-and-observers.md)
7. [Colonnes et structure des données](data-structure.md)
8. [Erreurs et rapport](errors-and-report.md)
9. [Gros volumes](large-datasets.md)
10. [Recettes](recipes.md)
