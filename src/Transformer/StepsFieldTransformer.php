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
use Ang3\Component\ETL\Contract\NamedFieldTransformerInterface;
use Ang3\Component\ETL\Exception\InvalidConfigurationException;
use Ang3\Component\ETL\Metadata\ComponentMetadata;
use Ang3\Component\ETL\Metadata\FieldMetadata;
use Ang3\Component\ETL\Registry\ComponentRegistry;

/**
 * Runs the named transformation steps declared by a field, in order.
 *
 * Register it first in the FieldTransformerRegistry: fields declaring steps are handled here, the other fields keep
 * being handled by the transformers selected through FieldTransformerInterface::supports().
 */
final class StepsFieldTransformer implements FieldTransformerInterface
{
    /**
     * Resolved options per step, computed once.
     *
     * @var \WeakMap<ComponentMetadata, array<string, mixed>>
     */
    private \WeakMap $resolvedOptions;

    /**
     * @param ComponentRegistry<NamedFieldTransformerInterface> $transformers
     */
    public function __construct(private readonly ComponentRegistry $transformers)
    {
        $this->resolvedOptions = new \WeakMap();
    }

    public function supports(FieldMetadata $field): bool
    {
        return $field->hasSteps();
    }

    public function transform(mixed $value, FieldMetadata $field, ContextInterface $context): mixed
    {
        foreach ($field->steps as $index => $step) {
            $transformer = $this->transformers->get($step->name);
            $value = $transformer->transform($value, $this->resolveOptions($transformer, $step, $index), $field, $context);
        }

        return $value;
    }

    /**
     * @return array<string, mixed>
     */
    private function resolveOptions(NamedFieldTransformerInterface $transformer, ComponentMetadata $step, int $index): array
    {
        if (isset($this->resolvedOptions[$step])) {
            return $this->resolvedOptions[$step];
        }

        try {
            $options = $transformer->optionsSchema()->resolve($step->options);
        } catch (InvalidConfigurationException $e) {
            throw $e->withPathPrefix(sprintf('steps[%d].options', $index));
        }

        return $this->resolvedOptions[$step] = $options;
    }
}
