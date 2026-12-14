# Custom transformers and presets

> 🇫🇷 [Version française](../fr/custom-transformers.md) · [← Cookbook](index.md)

## Writing a transformer

Implement `FieldTransformerInterface`: a stable name, an options schema and the transformation.

A transformation of one value, without the row (cleaning, parsing, formatting), is better written as a
[normalizer](https://github.com/Ang3/php-normalizer): it is reusable outside of the engine, and becomes a transformer with
`NormalizerTransformer`. Write a transformer when the row or the run is needed.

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
                appCode: 'invalid_iban', // your own code, on top of the library one
            );
        }

        return 'print' === $options['format'] ? trim(chunk_split($iban, 4, ' ')) : $iban;
    }

    // ...
}
```

Register it:

```php
$engine = PipelineBuilder::create()
    ->addTransformer(new IbanTransformer())
    ->writer($writer)
    ->buildEngine();
```

Rules of thumb:

- **Stateless**: the same instance transforms every row, with the options of each step.
- **Options** are resolved and validated before the first row: you receive them typed and complete (defaults applied).
- **Data errors** throw a `ValidationEtlException` (`InvalidFieldValueException`, `UnsupportedFieldValueException`...):
  the row becomes invalid, the run goes on. Any other exception is reported as a technical error, with the step index and
  transformer name.
- Return `null` unchanged unless your transformer is meant to produce a value from nothing.

## Helpers

- `TransformerTrait` (`Ang3\Component\ETL\Transformer`): `stringify()` (scalars and `Stringable` to string, else an
  `unsupported_field_value` error), `invalid()` (a validation error carrying the transformer name and your details),
  typed access to the resolved options (`stringOption()`, `boolOption()`, `stringListOption()`...).
- To clean text (Unicode spaces, invisible characters, typographic punctuation, accents, encodings), use the
  `StringHelper` of ang3/php-normalizer.

## Options schema

`OptionDefinition` describes one option:

| Argument        | Description                                                                               |
|-----------------|-------------------------------------------------------------------------------------------|
| `name`          | Option name.                                                                              |
| `type`          | `String`, `Int`, `Float` (accepts integers), `Number`, `Bool`, `List`, `Map` or `Mixed`.  |
| `required`      | The option must be given.                                                                 |
| `default`       | Value when not given.                                                                     |
| `nullable`      | Accept null.                                                                              |
| `allowedValues` | Accepted values (scalars).                                                                |
| `itemType`      | Type of the items of a `List`, of the values of a `Map`.                                  |
| `validator`     | `fn (mixed $value): ?string`, returns an error message or null.                           |
| `metadata`      | Free-form hints for your application (e.g. how to render the option in a form).           |

To check the options together (e.g. a minimum lower than a maximum), give the schema a validator returning the error
messages by path: `(new OptionsSchema(...))->withValidator(fn (array $options): array => $options['min'] > $options['max'] ? ['max' => 'The maximum is lower than the minimum.'] : [])`.

Unknown options are rejected. Every violation is reported with its path, e.g.
`fields[3].steps[1].options.decimal_separator`. The schemas are introspectable (`definitions()`): you can generate
documentation or a configuration form from them.

## Presets with ChainTransformer

A `ChainTransformer` is a named transformer made of configured steps: define once, reuse everywhere.

```php
use Ang3\Component\ETL\Metadata\ComponentMetadata;
use Ang3\Component\ETL\Transformer\ChainTransformer;

$builder = PipelineBuilder::create()->writer($writer);
$builder->addTransformer(ChainTransformer::fromRegistry('decimal_amount', [
    new ComponentMetadata('clean'),
    new ComponentMetadata('number', ['decimal_separator' => ',', 'precision' => 2, 'output' => 'string']),
], $builder->getTransformers()));

// then, in any field
steps: [new ComponentMetadata('decimal_amount')],
```

Or with instances: `new ChainTransformer('decimal_amount', [[new NormalizerTransformer('clean', CleanNormalizer::class), []], [new NormalizerTransformer('number', NumberNormalizer::class), ['precision' => 2, 'output' => 'string']]])`.
The options of the chained steps are validated when the chain is created.

## Validating a configuration without data

`DefaultConfigurationValidator` checks a `Definition` (the fields) against a registry: unique references, known
transformers, valid options. Use it to validate a configuration when it is saved, before any file is processed:

```php
use Ang3\Component\ETL\Configuration\DefaultConfigurationValidator;
use Ang3\Component\ETL\Definition\Definition;

$violations = (new DefaultConfigurationValidator($builder->getTransformers()))->validate(new Definition($fields));

foreach ($violations as $violation) {
    echo $violation->path.': '.$violation->message.PHP_EOL;
}
```

Next: [Row filters and validators](row-rules.md)
