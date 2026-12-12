<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Transformer;

use Ang3\Component\ETL\Contract\ContextInterface;
use Ang3\Component\ETL\Contract\FieldTransformerInterface;
use Ang3\Component\ETL\Exception\InvalidConfigurationException;
use Ang3\Component\ETL\Metadata\ComponentMetadata;
use Ang3\Component\ETL\Metadata\FieldMetadata;
use Ang3\Component\ETL\Options\OptionsSchema;
use Ang3\Component\ETL\Registry\ComponentRegistry;
use Webmozart\Assert\Assert;

/**
 * A named transformer made of a sequence of configured transformers: a reusable preset.
 *
 * E.g. "eur_amount" = "clean" + "number" with a comma decimal separator and 2 minor units, then used as a single step
 * in any field. The options of the chained transformers are resolved once, when the chain is created.
 */
final readonly class ChainTransformer implements FieldTransformerInterface
{
    /**
     * @var list<array{FieldTransformerInterface, array<string, mixed>}>
     */
    private array $steps;

    /**
     * @param list<array{FieldTransformerInterface, array<string, mixed>}> $steps transformers with their raw options
     *
     * @throws InvalidConfigurationException when the options of a step are invalid
     */
    public function __construct(private string $name, array $steps)
    {
        Assert::stringNotEmpty($name, 'A chain transformer requires a name.');
        Assert::notEmpty($steps, 'A chain transformer requires at least one step.');

        $resolved = [];

        foreach ($steps as $index => [$transformer, $options]) {
            try {
                $resolved[] = [$transformer, $transformer->optionsSchema()->resolve($options)];
            } catch (InvalidConfigurationException $e) {
                throw $e->withPathPrefix(sprintf('steps[%d].options', $index));
            }
        }

        $this->steps = $resolved;
    }

    /**
     * Creates a chain from declarative steps, whose transformers are taken from the registry.
     *
     * @param list<ComponentMetadata>                      $steps
     * @param ComponentRegistry<FieldTransformerInterface> $transformers
     */
    public static function fromRegistry(string $name, array $steps, ComponentRegistry $transformers): self
    {
        return new self($name, array_map(
            static fn (ComponentMetadata $step): array => [$transformers->get($step->name), $step->options],
            $steps,
        ));
    }

    public function name(): string
    {
        return $this->name;
    }

    public function optionsSchema(): OptionsSchema
    {
        return OptionsSchema::empty();
    }

    public function transform(mixed $value, array $options, FieldMetadata $field, ContextInterface $context): mixed
    {
        foreach ($this->steps as [$transformer, $stepOptions]) {
            $value = $transformer->transform($value, $stepOptions, $field, $context);
        }

        return $value;
    }
}
