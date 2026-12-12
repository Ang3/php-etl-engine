<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Processor;

use Ang3\Component\ETL\Contract\ContextInterface;
use Ang3\Component\ETL\Contract\Enum\ErrorStage;
use Ang3\Component\ETL\Contract\FieldProcessorInterface;
use Ang3\Component\ETL\Contract\FieldTransformerInterface;
use Ang3\Component\ETL\Contract\FieldValueResolverInterface;
use Ang3\Component\ETL\Exception\EtlException;
use Ang3\Component\ETL\Exception\FieldProcessingException;
use Ang3\Component\ETL\Exception\InvalidConfigurationException;
use Ang3\Component\ETL\Metadata\ComponentMetadata;
use Ang3\Component\ETL\Metadata\FieldMetadata;
use Ang3\Component\ETL\Registry\ComponentRegistry;

/**
 * Resolves the raw value of a field, runs its steps in order and writes the result on the output row.
 *
 * The options of each step are resolved once and kept for the next rows: the memory used does not grow with the
 * number of rows.
 */
final class DefaultFieldProcessor implements FieldProcessorInterface
{
    /**
     * @var \WeakMap<ComponentMetadata, array<string, mixed>>
     */
    private \WeakMap $resolvedOptions;

    /**
     * @param ComponentRegistry<FieldTransformerInterface> $transformers
     */
    public function __construct(
        private readonly FieldValueResolverInterface $valueResolver,
        private readonly ComponentRegistry $transformers,
    ) {
        $this->resolvedOptions = new \WeakMap();
    }

    public function process(FieldMetadata $field, ContextInterface $context): void
    {
        $value = $rawValue = $this->resolveValue($field, $context);

        foreach ($field->steps as $index => $step) {
            $value = $this->runStep($field, $index, $step, $value, $rawValue, $context);
        }

        $context->set($field->reference, $value);
    }

    private function resolveValue(FieldMetadata $field, ContextInterface $context): mixed
    {
        try {
            return $this->valueResolver->resolve($field, $context);
        } catch (EtlException $e) {
            throw $e;
        } catch (\Throwable $e) {
            throw new FieldProcessingException(field: $field, stage: ErrorStage::FieldResolution, rawValue: null, previous: $e);
        }
    }

    private function runStep(FieldMetadata $field, int $index, ComponentMetadata $step, mixed $value, mixed $rawValue, ContextInterface $context): mixed
    {
        $transformer = $this->transformers->get($step->name);

        try {
            return $transformer->transform($value, $this->resolveOptions($transformer, $step, $index), $field, $context);
        } catch (EtlException $e) {
            throw $e;
        } catch (\Throwable $e) {
            throw new FieldProcessingException(field: $field, stage: ErrorStage::FieldTransformation, rawValue: $rawValue, previous: $e, step: $index, transformer: $step->name);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function resolveOptions(FieldTransformerInterface $transformer, ComponentMetadata $step, int $index): array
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
