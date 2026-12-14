# Transformers sur mesure et préréglages

> 🇬🇧 [English version](../en/custom-transformers.md) · [← Cookbook](index.md)

## Écrire un transformer

Implémentez `FieldTransformerInterface` : un nom stable, un schéma d'options et la transformation.

Une transformation d'une valeur, sans la ligne (nettoyage, analyse, formatage), s'écrit plutôt comme un
[normaliseur](https://github.com/Ang3/php-normalizer) : il est réutilisable hors du moteur, et devient un transformer avec
`NormalizerTransformer`. Écrivez un transformer quand la ligne ou l'exécution sont nécessaires.

```php
use Ang3\Component\ETL\Contract\ContextInterface;
use Ang3\Component\ETL\Contract\Enum\EtlErrorCode;
use Ang3\Component\ETL\Contract\FieldTransformerInterface;
use Ang3\Component\ETL\Exception\InvalidFieldValueException;
use Ang3\Component\ETL\Metadata\FieldMetadata;
use Ang3\Component\ETL\Options\OptionDefinition;
use Ang3\Component\ETL\Options\OptionsSchema;
use Ang3\Component\ETL\Options\OptionType;

final class IbanTransformer implements FieldTransformerInterface
{
    public function name(): string
    {
        return 'iban';
    }

    public function optionsSchema(): OptionsSchema
    {
        return new OptionsSchema(
            new OptionDefinition('countries', OptionType::List, default: [], itemType: OptionType::String),
            new OptionDefinition('format', OptionType::String, default: 'compact', allowedValues: ['compact', 'print']),
        );
    }

    public function transform(mixed $value, array $options, FieldMetadata $field, ContextInterface $context): mixed
    {
        if (null === $value) {
            return null;
        }

        $iban = strtoupper(preg_replace('/\s+/', '', (string) $value));

        if (!$this->isValid($iban, $options['countries'])) {
            throw new InvalidFieldValueException(
                field: $field,
                value: $value,
                errorCode: EtlErrorCode::InvalidFieldValue,
                details: ['transformer' => 'iban', 'expected' => 'a valid IBAN'],
                appCode: 'invalid_iban', // votre propre code, en plus de celui de la librairie
            );
        }

        return 'print' === $options['format'] ? trim(chunk_split($iban, 4, ' ')) : $iban;
    }

    // ...
}
```

L'enregistrer :

```php
$engine = PipelineBuilder::create()
    ->addTransformer(new IbanTransformer())
    ->writer($writer)
    ->buildEngine();
```

Règles de base :

- **Sans état** : la même instance transforme toutes les lignes, avec les options de chaque étape.
- **Les options** sont résolues et validées avant la première ligne : vous les recevez typées et complètes (valeurs par
  défaut appliquées).
- **Une erreur de données** lève une `ValidationEtlException` (`InvalidFieldValueException`,
  `UnsupportedFieldValueException`…) : la ligne devient invalide et le traitement continue. Toute autre exception est
  rapportée comme une erreur technique, avec la position de l'étape et le nom du transformer.
- Renvoyez `null` tel quel, sauf si votre transformer doit produire une valeur à partir de rien.

## Utilitaires

- `TransformerTrait` (`Ang3\Component\ETL\Transformer`) : `stringify()` (scalaires et `Stringable` en chaîne, sinon une
  erreur `unsupported_field_value`), `invalid()` (une erreur de validation portant le nom du transformer et vos détails),
  lecture typée des options résolues (`stringOption()`, `boolOption()`, `stringListOption()`…).
- Pour nettoyer du texte (espaces Unicode, caractères invisibles, ponctuation typographique, accents, encodages),
  utilisez le `StringHelper` de ang3/php-normalizer.

## Schéma d'options

`OptionDefinition` décrit une option :

| Argument        | Description                                                                                |
|-----------------|--------------------------------------------------------------------------------------------|
| `name`          | Nom de l'option.                                                                           |
| `type`          | `String`, `Int`, `Float` (accepte les entiers), `Number`, `Bool`, `List`, `Map` ou `Mixed`.|
| `required`      | L'option doit être fournie.                                                                |
| `default`       | Valeur si elle n'est pas fournie.                                                          |
| `nullable`      | Accepter null.                                                                             |
| `allowedValues` | Valeurs acceptées (scalaires).                                                             |
| `itemType`      | Type des éléments d'une `List`, des valeurs d'une `Map`.                                   |
| `validator`     | `fn (mixed $value): ?string`, renvoie un message d'erreur ou null.                         |
| `metadata`      | Indications libres pour votre application (par exemple, comment afficher l'option dans un formulaire). |

Pour contrôler les options ensemble (par exemple un minimum inférieur à un maximum), donnez au schéma un validateur qui
renvoie les messages d'erreur par chemin : `(new OptionsSchema(...))->withValidator(fn (array $options): array => $options['min'] > $options['max'] ? ['max' => 'Le maximum est inférieur au minimum.'] : [])`.

Les options inconnues sont refusées. Chaque violation est rapportée avec son chemin, par exemple
`fields[3].steps[1].options.decimal_separator`. Les schémas sont consultables (`definitions()`) : vous pouvez en générer
une documentation ou un formulaire de configuration.

## Préréglages avec ChainTransformer

Un `ChainTransformer` est un transformer nommé composé d'étapes configurées : on le définit une fois, on le réutilise partout.

```php
use Ang3\Component\ETL\Metadata\ComponentMetadata;
use Ang3\Component\ETL\Transformer\ChainTransformer;

$builder = PipelineBuilder::create()->writer($writer);
$builder->addTransformer(ChainTransformer::fromRegistry('decimal_amount', [
    new ComponentMetadata('clean'),
    new ComponentMetadata('number', ['decimal_separator' => ',', 'precision' => 2, 'output' => 'string']),
], $builder->getTransformers()));

// puis, dans n'importe quel champ
steps: [new ComponentMetadata('decimal_amount')],
```

Ou avec des instances : `new ChainTransformer('decimal_amount', [[new NormalizerTransformer('clean', CleanNormalizer::class), []], [new NormalizerTransformer('number', NumberNormalizer::class), ['precision' => 2, 'output' => 'string']]])`.
Les options des étapes enchaînées sont validées à la création de la chaîne.

## Valider une configuration sans données

`DefaultConfigurationValidator` contrôle une `Definition` (les champs) par rapport à un registre : références uniques,
transformers connus, options valides. Utilisez-le pour valider une configuration au moment où elle est enregistrée, avant
tout traitement de fichier :

```php
use Ang3\Component\ETL\Configuration\DefaultConfigurationValidator;
use Ang3\Component\ETL\Definition\Definition;

$violations = (new DefaultConfigurationValidator($builder->getTransformers()))->validate(new Definition($fields));

foreach ($violations as $violation) {
    echo $violation->path.': '.$violation->message.PHP_EOL;
}
```

Suite : [Filtres et validateurs de ligne](row-rules.md)
