<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Pipeline;

use Ang3\Component\ETL\Column\ColumnMatcher;
use Ang3\Component\ETL\Column\ColumnNormalizer;
use Ang3\Component\ETL\Configuration\DefaultConfigurationValidator;
use Ang3\Component\ETL\Contract\ColumnResolverInterface;
use Ang3\Component\ETL\Contract\ContextFactoryInterface;
use Ang3\Component\ETL\Contract\ErrorFactoryInterface;
use Ang3\Component\ETL\Contract\FieldTransformerInterface;
use Ang3\Component\ETL\Contract\OutputRowFactoryInterface;
use Ang3\Component\ETL\Contract\PipelineObserverInterface;
use Ang3\Component\ETL\Contract\RowFilterInterface;
use Ang3\Component\ETL\Contract\RowValidatorInterface;
use Ang3\Component\ETL\Contract\StructureValidatorInterface;
use Ang3\Component\ETL\Contract\WriterInterface;
use Ang3\Component\ETL\Engine;
use Ang3\Component\ETL\Factory\DefaultContextFactory;
use Ang3\Component\ETL\Factory\DefaultErrorFactory;
use Ang3\Component\ETL\Factory\DefaultOutputRowFactory;
use Ang3\Component\ETL\Filter\Generic\GenericRowFilters;
use Ang3\Component\ETL\Processor\DefaultFieldProcessor;
use Ang3\Component\ETL\Processor\DefaultRowRulesProcessor;
use Ang3\Component\ETL\Registry\ComponentRegistry;
use Ang3\Component\ETL\Resolver\DefaultFieldValueResolver;
use Ang3\Component\ETL\Resolver\NormalizingColumnResolver;
use Ang3\Component\ETL\Structure\DefaultStructureValidator;
use Ang3\Component\ETL\Transformer\Generic\GenericTransformers;
use Ang3\Component\ETL\Validator\Generic\GenericRowValidators;

/**
 * Builds a DefaultPipeline wired with shared component registries and sensible defaults.
 *
 * Only the writer is required. The generic transformers, row filters and row validators are registered by default.
 */
final class PipelineBuilder
{
    /**
     * @var ComponentRegistry<FieldTransformerInterface>
     */
    private ComponentRegistry $transformers;

    /**
     * @var ComponentRegistry<RowFilterInterface>
     */
    private ComponentRegistry $rowFilters;

    /**
     * @var ComponentRegistry<RowValidatorInterface>
     */
    private ComponentRegistry $rowValidators;

    private ?WriterInterface $writer = null;
    private ColumnMatcher $columnMatcher;
    private ?ColumnResolverInterface $columnResolver = null;
    private ?StructureValidatorInterface $structureValidator = null;
    private bool $unknownColumnsAsErrors = false;
    private bool $failOnStructureErrors = true;
    private ?ContextFactoryInterface $contextFactory = null;
    private OutputRowFactoryInterface $outputRowFactory;
    private ErrorFactoryInterface $errorFactory;
    private bool $stopOnWriteError = false;

    /**
     * @var list<PipelineObserverInterface>
     */
    private array $observers = [];

    public function __construct()
    {
        $this->transformers = GenericTransformers::registry();
        $this->rowFilters = GenericRowFilters::registry();
        $this->rowValidators = GenericRowValidators::registry();
        $this->columnMatcher = new ColumnMatcher();
        $this->outputRowFactory = new DefaultOutputRowFactory();
        $this->errorFactory = new DefaultErrorFactory();
    }

    public static function create(): self
    {
        return new self();
    }

    public function writer(WriterInterface $writer): self
    {
        $this->writer = $writer;

        return $this;
    }

    /**
     * Registers an additional transformer (a custom one, or a ChainTransformer preset).
     */
    public function addTransformer(FieldTransformerInterface $transformer): self
    {
        $this->transformers->add($transformer);

        return $this;
    }

    /**
     * Replaces the whole transformer registry (the generic transformers included).
     *
     * @param ComponentRegistry<FieldTransformerInterface> $transformers
     */
    public function transformers(ComponentRegistry $transformers): self
    {
        $this->transformers = $transformers;

        return $this;
    }

    public function addRowFilter(RowFilterInterface $filter): self
    {
        $this->rowFilters->add($filter);

        return $this;
    }

    /**
     * Replaces the whole row filter registry (the generic filters included).
     *
     * @param ComponentRegistry<RowFilterInterface> $filters
     */
    public function rowFilters(ComponentRegistry $filters): self
    {
        $this->rowFilters = $filters;

        return $this;
    }

    public function addRowValidator(RowValidatorInterface $validator): self
    {
        $this->rowValidators->add($validator);

        return $this;
    }

    /**
     * Replaces the whole row validator registry (the generic validators included).
     *
     * @param ComponentRegistry<RowValidatorInterface> $validators
     */
    public function rowValidators(ComponentRegistry $validators): self
    {
        $this->rowValidators = $validators;

        return $this;
    }

    /**
     * Sets how column names are normalized, both to read the values and to validate the structure of the data (by
     * default: trimmed, inner spaces collapsed, case- and accent-insensitive).
     */
    public function columnNormalizer(ColumnNormalizer $normalizer): self
    {
        $this->columnMatcher = new ColumnMatcher($normalizer);

        return $this;
    }

    /**
     * Makes the columns used by no field structure errors (warnings by default).
     */
    public function unknownColumnsAsErrors(bool $errors = true): self
    {
        $this->unknownColumnsAsErrors = $errors;

        return $this;
    }

    /**
     * Whether structure errors abort the run before the first row (true by default).
     */
    public function failOnStructureErrors(bool $fail = true): self
    {
        $this->failOnStructureErrors = $fail;

        return $this;
    }

    /**
     * Replaces the structure validator (by default: DefaultStructureValidator with the column normalizer).
     */
    public function structureValidator(StructureValidatorInterface $structureValidator): self
    {
        $this->structureValidator = $structureValidator;

        return $this;
    }

    /**
     * Replaces the column resolver (by default: NormalizingColumnResolver with the column normalizer; use
     * DefaultColumnResolver to read the columns by their exact name only).
     */
    public function columnResolver(ColumnResolverInterface $columnResolver): self
    {
        $this->columnResolver = $columnResolver;

        return $this;
    }

    public function contextFactory(ContextFactoryInterface $contextFactory): self
    {
        $this->contextFactory = $contextFactory;

        return $this;
    }

    public function outputRowFactory(OutputRowFactoryInterface $outputRowFactory): self
    {
        $this->outputRowFactory = $outputRowFactory;

        return $this;
    }

    public function errorFactory(ErrorFactoryInterface $errorFactory): self
    {
        $this->errorFactory = $errorFactory;

        return $this;
    }

    /**
     * Adds an observer following the runs (e.g. a ProgressObserver).
     */
    public function addObserver(PipelineObserverInterface $observer): self
    {
        $this->observers[] = $observer;

        return $this;
    }

    /**
     * Makes a writer failure abort the run (by default it is reported and the run goes on).
     */
    public function stopOnWriteError(bool $stop = true): self
    {
        $this->stopOnWriteError = $stop;

        return $this;
    }

    /**
     * @return ComponentRegistry<FieldTransformerInterface>
     */
    public function getTransformers(): ComponentRegistry
    {
        return $this->transformers;
    }

    /**
     * @return ComponentRegistry<RowFilterInterface>
     */
    public function getRowFilters(): ComponentRegistry
    {
        return $this->rowFilters;
    }

    /**
     * @return ComponentRegistry<RowValidatorInterface>
     */
    public function getRowValidators(): ComponentRegistry
    {
        return $this->rowValidators;
    }

    /**
     * Validator of the structure of the data, sharing the column normalizer of the pipeline: usable on its own, e.g. to
     * check data before processing it.
     */
    public function getStructureValidator(): StructureValidatorInterface
    {
        return $this->structureValidator ?? new DefaultStructureValidator($this->columnMatcher, $this->unknownColumnsAsErrors);
    }

    /**
     * @throws \LogicException when no writer was given
     */
    public function build(): DefaultPipeline
    {
        if (null === $this->writer) {
            throw new \LogicException('A writer is required to build a pipeline.');
        }

        // The same column lookup for the field sources and the context (row filters, validators, templates...)
        $columnResolver = $this->columnResolver ?? new NormalizingColumnResolver($this->columnMatcher);

        return new DefaultPipeline(
            configurationValidator: new DefaultConfigurationValidator($this->transformers, $this->rowFilters, $this->rowValidators),
            structureValidator: $this->getStructureValidator(),
            fieldProcessor: new DefaultFieldProcessor(new DefaultFieldValueResolver($columnResolver), $this->transformers),
            rowRulesProcessor: new DefaultRowRulesProcessor($this->rowFilters, $this->rowValidators),
            writer: $this->writer,
            contextFactory: $this->contextFactory ?? new DefaultContextFactory($columnResolver),
            outputRowFactory: $this->outputRowFactory,
            errorFactory: $this->errorFactory,
            observers: $this->observers,
            stopOnWriteError: $this->stopOnWriteError,
            failOnStructureErrors: $this->failOnStructureErrors,
        );
    }

    public function buildEngine(): Engine
    {
        return new Engine($this->build());
    }
}
