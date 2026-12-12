<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Configuration;

use Ang3\Component\ETL\Contract\ConfigurableComponentInterface;
use Ang3\Component\ETL\Contract\ConfigurationValidatorInterface;
use Ang3\Component\ETL\Contract\FieldTransformerInterface;
use Ang3\Component\ETL\Contract\RowFilterInterface;
use Ang3\Component\ETL\Contract\RowValidatorInterface;
use Ang3\Component\ETL\Definition\Definition;
use Ang3\Component\ETL\Exception\InvalidConfigurationException;
use Ang3\Component\ETL\Metadata\ComponentMetadata;
use Ang3\Component\ETL\Registry\ComponentRegistry;

/**
 * Validates a definition against the registered components, without any data.
 *
 * Checks that field references are unique and not empty, and that every transformer, row filter and row validator
 * exists and has valid options.
 */
final readonly class DefaultConfigurationValidator implements ConfigurationValidatorInterface
{
    /**
     * @param ComponentRegistry<FieldTransformerInterface> $transformers
     * @param ComponentRegistry<RowFilterInterface>        $filters
     * @param ComponentRegistry<RowValidatorInterface>     $validators
     */
    public function __construct(
        private ComponentRegistry $transformers,
        private ComponentRegistry $filters = new ComponentRegistry(componentType: 'row filter'),
        private ComponentRegistry $validators = new ComponentRegistry(componentType: 'row validator'),
    ) {
    }

    public function validate(Definition $definition): array
    {
        $violations = [];
        $references = [];

        foreach ($definition->fields as $index => $field) {
            $path = sprintf('fields[%d]', $index);

            if ('' === trim($field->reference)) {
                $violations[] = new ConfigurationViolation(
                    path: $path.'.reference',
                    code: ConfigurationViolationCode::InvalidStructure,
                    message: 'A field reference cannot be empty.',
                );
            } elseif (\array_key_exists($field->reference, $references)) {
                $violations[] = new ConfigurationViolation(
                    path: $path.'.reference',
                    code: ConfigurationViolationCode::DuplicateReference,
                    message: sprintf('The field reference "%s" is already used by fields[%d].', $field->reference, $references[$field->reference]),
                    parameters: ['reference' => $field->reference],
                );
            } else {
                $references[$field->reference] = $index;
            }

            foreach ($field->steps as $stepIndex => $step) {
                array_push($violations, ...$this->validateComponent($this->transformers, $step, sprintf('%s.steps[%d]', $path, $stepIndex)));
            }
        }

        foreach ($definition->filters as $index => $filter) {
            array_push($violations, ...$this->validateComponent($this->filters, $filter->component, sprintf('filters[%d]', $index)));
        }

        foreach ($definition->validators as $index => $validator) {
            array_push($violations, ...$this->validateComponent($this->validators, $validator, sprintf('validators[%d]', $index)));
        }

        return $violations;
    }

    /**
     * @template T of ConfigurableComponentInterface
     *
     * @param ComponentRegistry<T> $registry
     *
     * @return list<ConfigurationViolation>
     */
    private function validateComponent(ComponentRegistry $registry, ComponentMetadata $component, string $path): array
    {
        if (!$registry->has($component->name)) {
            return [new ConfigurationViolation(
                path: $path.'.name',
                code: ConfigurationViolationCode::UnknownComponent,
                message: sprintf('Unknown %s "%s".', $registry->componentType(), $component->name),
                parameters: ['name' => $component->name, 'component_type' => $registry->componentType()],
            )];
        }

        try {
            $registry->get($component->name)->optionsSchema()->resolve($component->options);
        } catch (InvalidConfigurationException $e) {
            return $e->withPathPrefix($path.'.options')->violations();
        }

        return [];
    }
}
