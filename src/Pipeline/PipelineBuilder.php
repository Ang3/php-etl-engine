<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Pipeline;

use Ang3\Component\ETL\Configuration\DefaultConfigurationValidator;
use Ang3\Component\ETL\Contract\ContextFactoryInterface;
use Ang3\Component\ETL\Contract\ErrorFactoryInterface;
use Ang3\Component\ETL\Contract\FieldTransformerInterface;
use Ang3\Component\ETL\Contract\HeaderResolverInterface;
use Ang3\Component\ETL\Contract\OutputRowFactoryInterface;
use Ang3\Component\ETL\Contract\PipelineObserverInterface;
use Ang3\Component\ETL\Contract\WriterInterface;
use Ang3\Component\ETL\Engine;
use Ang3\Component\ETL\Factory\DefaultContextFactory;
use Ang3\Component\ETL\Factory\DefaultErrorFactory;
use Ang3\Component\ETL\Factory\DefaultOutputRowFactory;
use Ang3\Component\ETL\Processor\DefaultFieldProcessor;
use Ang3\Component\ETL\Registry\ComponentRegistry;
use Ang3\Component\ETL\Resolver\DefaultFieldValueResolver;
use Ang3\Component\ETL\Resolver\DefaultHeaderResolver;
use Ang3\Component\ETL\Transformer\Generic\GenericTransformers;

/**
 * Builds a DefaultPipeline wired with a single transformer registry and sensible defaults.
 *
 * Only the writer is required. The generic transformers are registered by default.
 */
final class PipelineBuilder
{
    /**
     * @var ComponentRegistry<FieldTransformerInterface>
     */
    private ComponentRegistry $transformers;

    private ?WriterInterface $writer = null;
    private HeaderResolverInterface $headerResolver;
    private ContextFactoryInterface $contextFactory;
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
        $this->headerResolver = new DefaultHeaderResolver();
        $this->contextFactory = new DefaultContextFactory();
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

    public function headerResolver(HeaderResolverInterface $headerResolver): self
    {
        $this->headerResolver = $headerResolver;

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
     * @throws \LogicException when no writer was given
     */
    public function build(): DefaultPipeline
    {
        if (null === $this->writer) {
            throw new \LogicException('A writer is required to build a pipeline.');
        }

        return new DefaultPipeline(
            configurationValidator: new DefaultConfigurationValidator($this->transformers),
            fieldProcessor: new DefaultFieldProcessor(new DefaultFieldValueResolver($this->headerResolver), $this->transformers),
            writer: $this->writer,
            contextFactory: $this->contextFactory,
            outputRowFactory: $this->outputRowFactory,
            errorFactory: $this->errorFactory,
            observers: $this->observers,
            stopOnWriteError: $this->stopOnWriteError,
        );
    }

    public function buildEngine(): Engine
    {
        return new Engine($this->build());
    }
}
