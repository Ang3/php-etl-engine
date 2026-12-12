<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Processor;

use Ang3\Component\ETL\Contract\ConfigurableComponentInterface;
use Ang3\Component\ETL\Contract\ContextInterface;
use Ang3\Component\ETL\Contract\RowFilterInterface;
use Ang3\Component\ETL\Contract\RowRulesProcessorInterface;
use Ang3\Component\ETL\Contract\RowValidatorInterface;
use Ang3\Component\ETL\Metadata\ComponentMetadata;
use Ang3\Component\ETL\Metadata\RowFilterMetadata;
use Ang3\Component\ETL\Registry\ComponentRegistry;
use Ang3\Component\ETL\Result\SkipReason;

/**
 * Runs row filters and row validators taken from their registries, resolving their options once.
 */
final class DefaultRowRulesProcessor implements RowRulesProcessorInterface
{
    /**
     * @var \WeakMap<ComponentMetadata, array<string, mixed>>
     */
    private \WeakMap $resolvedOptions;

    /**
     * @param ComponentRegistry<RowFilterInterface>    $filters
     * @param ComponentRegistry<RowValidatorInterface> $validators
     */
    public function __construct(
        private readonly ComponentRegistry $filters,
        private readonly ComponentRegistry $validators,
    ) {
        $this->resolvedOptions = new \WeakMap();
    }

    public function filter(RowFilterMetadata $filter, ContextInterface $context): ?SkipReason
    {
        $component = $this->filters->get($filter->component->name);

        return $component->filter($this->resolveOptions($component, $filter->component), $context)?->withFilter($component->name());
    }

    public function validate(ComponentMetadata $validator, ContextInterface $context): void
    {
        $component = $this->validators->get($validator->name);
        $component->validate($this->resolveOptions($component, $validator), $context);
    }

    /**
     * @return array<string, mixed>
     */
    private function resolveOptions(ConfigurableComponentInterface $component, ComponentMetadata $metadata): array
    {
        return $this->resolvedOptions[$metadata] ??= $component->optionsSchema()->resolve($metadata->options);
    }
}
