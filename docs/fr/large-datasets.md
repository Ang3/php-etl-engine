# Gros volumes

> 🇬🇧 [English version](../en/large-datasets.md) · [← Cookbook](index.md)

Le moteur est conçu pour normaliser des millions de lignes avec une consommation mémoire constante.

## Ce que garantit le moteur

- Les lignes sont **lues en flux** : chaque ligne est lue, traitée et transmise au writer avant la lecture de la suivante.
  Aucune n'est conservée ensuite.
- Le contexte et la ligne de sortie d'une ligne sont abandonnés une fois la ligne écrite.
- Les caches sont bornés par la configuration, jamais par les données : les options de chaque étape sont résolues une
  seule fois.
- Le rapport conserve des compteurs et un échantillon plafonné d'erreurs (`new EtlReport(maxSampleErrors: ...)`).

## Ce que vous devez faire

**Lire la source au fil de l'eau.** Fournissez un générateur, jamais un tableau contenant toutes les lignes :

```php
function readCsv(string $path): \Generator
{
    $handle = fopen($path, 'rb');
    $headers = fgetcsv($handle, separator: ';');

    while (false !== ($line = fgetcsv($handle, separator: ';'))) {
        yield array_combine($headers, $line);
    }

    fclose($handle);
}

$dataset = Dataset::fromArrays($fields, readCsv('/path/to/file.csv'), firstSourceLineNumber: 2);
```

**Écrire par lots.** Accumulez les lignes dans votre writer et videz le tampon toutes les N lignes (par exemple avec des
insertions multi-lignes), plutôt qu'une requête par ligne — et ne gardez pas les lignes écrites en mémoire.

**Ne rien accumuler dans vos composants.** Un transformer ou un writer ne doit pas conserver de données par ligne dans ses
propriétés (un cache de recherche doit être borné).

**Avec Doctrine**, évitez l'ORM pour les écritures en staging (utilisez des insertions groupées DBAL), ou videz
l'entity manager après chaque lot.
