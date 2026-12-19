<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Pipeline;

use Ang3\Component\ETL\Contract\ColumnsAwareDatasetInterface;
use Ang3\Component\ETL\Contract\ConfigurationValidatorInterface;
use Ang3\Component\ETL\Contract\ContextFactoryInterface;
use Ang3\Component\ETL\Contract\ContextInterface;
use Ang3\Component\ETL\Contract\DatasetInterface;
use Ang3\Component\ETL\Contract\Enum\ErrorStage;
use Ang3\Component\ETL\Contract\Enum\ErrorType;
use Ang3\Component\ETL\Contract\Enum\EtlErrorCode;
use Ang3\Component\ETL\Contract\Enum\FilterPhase;
use Ang3\Component\ETL\Contract\Enum\RowStatus;
use Ang3\Component\ETL\Contract\ErrorFactoryInterface;
use Ang3\Component\ETL\Contract\FieldProcessorInterface;
use Ang3\Component\ETL\Contract\LifecycleAwareWriterInterface;
use Ang3\Component\ETL\Contract\OutputRowFactoryInterface;
use Ang3\Component\ETL\Contract\PipelineInterface;
use Ang3\Component\ETL\Contract\PipelineObserverInterface;
use Ang3\Component\ETL\Contract\RowInterface;
use Ang3\Component\ETL\Contract\RowRulesProcessorInterface;
use Ang3\Component\ETL\Contract\StructureValidatorInterface;
use Ang3\Component\ETL\Contract\WriterInterface;
use Ang3\Component\ETL\Definition\Definition;
use Ang3\Component\ETL\Error\EtlError;
use Ang3\Component\ETL\Exception\InvalidConfigurationException;
use Ang3\Component\ETL\Exception\InvalidFieldValueException;
use Ang3\Component\ETL\Exception\UnsupportedFieldValueException;
use Ang3\Component\ETL\Metadata\ComponentMetadata;
use Ang3\Component\ETL\Metadata\FieldMetadata;
use Ang3\Component\ETL\Metadata\InvalidFieldPolicy;
use Ang3\Component\ETL\Metadata\RowFilterMetadata;
use Ang3\Component\ETL\Result\EtlReport;
use Ang3\Component\ETL\Result\ProcessedRow;
use Ang3\Component\ETL\Result\SkipReason;

/**
 * Validates the configuration, then processes the rows one at a time and hands each of them to the writer.
 *
 * Run order: observers notified of the start, configuration validated, structure of the data validated (datasets
 * knowing their columns), writer opened (lifecycle-aware writers), rows
 * processed and written one at a time, writer closed (always, once opened), observers notified of the end.
 *
 * Rows are streamed: none is kept once written, so the memory used does not grow with the number of rows.
 * Use PipelineBuilder to create a pipeline with sensible defaults.
 */
readonly class DefaultPipeline implements PipelineInterface
{
    /**
     * Code of the skip reason of a row skipped through the policy of an invalid field (InvalidFieldPolicy::Skip).
     */
    public const INVALID_FIELD_SKIP_REASON = 'invalid_field';

    /**
     * @param list<PipelineObserverInterface> $observers
     * @param bool                            $stopOnWriteError      whether a writer failure aborts the run (by default it is reported and the run goes on)
     * @param bool                            $failOnStructureErrors whether structure errors abort the run before the first row
     */
    public function __construct(
        private ConfigurationValidatorInterface $configurationValidator,
        private StructureValidatorInterface $structureValidator,
        private FieldProcessorInterface $fieldProcessor,
        private RowRulesProcessorInterface $rowRulesProcessor,
        private WriterInterface $writer,
        private ContextFactoryInterface $contextFactory,
        private OutputRowFactoryInterface $outputRowFactory,
        private ErrorFactoryInterface $errorFactory,
        private array $observers = [],
        private bool $stopOnWriteError = false,
        private bool $failOnStructureErrors = true,
    ) {
    }

    public function process(DatasetInterface $dataset, array $options = []): EtlReport
    {
        $report = new EtlReport();
        $report->markStarted();
        $this->notify($report, static fn (PipelineObserverInterface $observer) => $observer->onStart($dataset, $options));

        try {
            $this->run($dataset, $options, $report);
        } catch (\Throwable $e) {
            $report->markFatal(self::technicalError($e, ErrorStage::Pipeline, EtlErrorCode::UnexpectedError));
        }

        $report->markFinished();
        $this->notify($report, static fn (PipelineObserverInterface $observer) => $observer->onFinish($report));

        return $report;
    }

    /**
     * @param array<string, mixed> $options
     */
    private function run(DatasetInterface $dataset, array $options, EtlReport $report): void
    {
        $definition = $dataset->getDefinition();

        if (!$this->validateConfiguration($definition, $report)
            || !$this->validateStructure($dataset, $definition, $report)
            || !$this->openWriter($dataset, $options, $report)) {
            return;
        }

        try {
            $this->processRows($dataset, $definition, $options, $report);
        } catch (\Throwable $e) {
            // Reported before closing the writer, so that it knows the run was aborted
            $report->markFatal(self::technicalError($e, ErrorStage::Pipeline, EtlErrorCode::UnexpectedError));
        }

        $this->closeWriter($report);
    }

    /**
     * @param array<string, mixed> $options
     */
    private function processRows(DatasetInterface $dataset, Definition $definition, array $options, EtlReport $report): void
    {
        foreach ($dataset->getRows() as $row) {
            [$processedRow, $context] = $this->processRow($row, $dataset, $definition, $options, $report);

            $written = $this->writeRow($processedRow, $context, $report);
            $this->notify($report, static fn (PipelineObserverInterface $observer) => $observer->onRowProcessed($processedRow, $report));

            if (!$written && $this->stopOnWriteError) {
                return;
            }
        }
    }

    /**
     * Row processing: filters before the fields, fields, filters after the fields, then row validators. Each stage
     * runs only if the previous ones neither skipped the row nor failed.
     *
     * @param array<string, mixed> $options
     *
     * @return array{ProcessedRow, ContextInterface}
     */
    private function processRow(RowInterface $row, DatasetInterface $dataset, Definition $definition, array $options, EtlReport $report): array
    {
        $report->incrementProcessedRows();

        $output = $this->outputRowFactory->create();
        $context = $this->contextFactory->create($dataset, $row, $output, $options);
        $errors = [];
        $warnings = [];
        $skipReason = $this->applyFilters($definition->filtersOf(FilterPhase::BeforeFields), $context, $report, $errors);

        if (null === $skipReason && [] === $errors) {
            $skipReason = $this->processFields($definition->fields, $context, $report, $errors, $warnings);
        }

        if (null === $skipReason && [] === $errors) {
            $skipReason = $this->applyFilters($definition->filtersOf(FilterPhase::AfterFields), $context, $report, $errors);
        }

        if (null === $skipReason && [] === $errors) {
            $errors = $this->runValidators($definition->validators, $context, $report);
        }

        $status = match (true) {
            null !== $skipReason => RowStatus::Skipped,
            [] !== $errors => RowStatus::Invalid,
            default => RowStatus::Valid,
        };

        match ($status) {
            RowStatus::Skipped => $report->incrementSkippedRows($skipReason),
            RowStatus::Invalid => $report->incrementInvalidRows($errors),
            RowStatus::Valid => $report->incrementValidRows(),
        };

        // The warnings of an invalid row are not reported: its errors are
        if (RowStatus::Invalid === $status) {
            $warnings = [];
        }

        $report->addWarnings($warnings);

        return [new ProcessedRow(
            input: $row,
            output: $output,
            status: $status,
            rowIndex: $context->rowIndex(),
            sourceLineNumber: $context->sourceLineNumber(),
            errors: $errors,
            skipReason: $skipReason,
            warnings: $warnings,
        ), $context];
    }

    /**
     * Runs the filters in order: the first one skipping the row wins. A failing filter makes the row invalid.
     *
     * @param list<RowFilterMetadata> $filters
     * @param list<EtlError>          $errors
     */
    private function applyFilters(array $filters, ContextInterface $context, EtlReport $report, array &$errors): ?SkipReason
    {
        foreach ($filters as $filter) {
            try {
                $skipReason = $this->rowRulesProcessor->filter($filter, $context);
            } catch (\Throwable $e) {
                $error = $this->errorFactory->create($e, ErrorStage::RowFiltering, $context);
                $errors[] = $error;
                $report->addError($error);

                return null;
            }

            if (null !== $skipReason) {
                return $skipReason;
            }
        }

        return null;
    }

    /**
     * Runs every validator, collecting one error per broken rule.
     *
     * @param list<ComponentMetadata> $validators
     *
     * @return list<EtlError>
     */
    private function runValidators(array $validators, ContextInterface $context, EtlReport $report): array
    {
        $errors = [];

        foreach ($validators as $validator) {
            try {
                $this->rowRulesProcessor->validate($validator, $context);
            } catch (\Throwable $e) {
                $error = $this->errorFactory->create($e, ErrorStage::RowValidation, $context);
                $errors[] = $error;
                $report->addError($error);
            }
        }

        return $errors;
    }

    /**
     * Validates the definition before the first row: an invalid configuration is fatal and no row is processed.
     */
    private function validateConfiguration(Definition $definition, EtlReport $report): bool
    {
        $violations = $this->configurationValidator->validate($definition);

        if ([] === $violations) {
            return true;
        }

        $exception = new InvalidConfigurationException($violations);
        $report->setConfigurationViolations($violations);
        $report->markFatal(new EtlError(
            errorCode: $exception->errorCode(),
            type: ErrorType::Technical,
            stage: ErrorStage::Configuration,
            message: $exception->getMessage(),
            errorParameters: $exception->errorParameters(),
            exceptionClass: $exception::class,
        ));

        return false;
    }

    /**
     * Validates the columns of the data before the first row, when the dataset knows them.
     */
    private function validateStructure(DatasetInterface $dataset, Definition $definition, EtlReport $report): bool
    {
        if (!$dataset instanceof ColumnsAwareDatasetInterface || null === ($columns = $dataset->getColumns())) {
            return true;
        }

        $structureReport = $this->structureValidator->validate($definition, $columns);
        $report->setStructureReport($structureReport);
        $errors = $structureReport->errors();

        if ([] === $errors || !$this->failOnStructureErrors) {
            return true;
        }

        $report->markFatal(new EtlError(
            errorCode: EtlErrorCode::StructureViolation,
            type: ErrorType::Validation,
            stage: ErrorStage::Structure,
            message: sprintf("Invalid structure of the data:\n- %s", implode("\n- ", array_map(static fn ($violation): string => $violation->message, $errors))),
            errorParameters: ['violations' => \count($errors)],
        ));

        return false;
    }

    /**
     * Processes every field, even after an error, to report all the errors of the row. The validation errors of a field
     * follow its policy (InvalidFieldPolicy): an error, or a warning with a null or the last valid value, or a skipped row.
     *
     * @param list<FieldMetadata> $fields
     * @param list<EtlError>      $errors
     * @param list<EtlError>      $warnings
     *
     * @return SkipReason|null why the row is skipped, through the policy of a field
     */
    private function processFields(array $fields, ContextInterface $context, EtlReport $report, array &$errors, array &$warnings): ?SkipReason
    {
        $skipReason = null;

        foreach ($fields as $field) {
            try {
                $this->fieldProcessor->process($field, $context);
            } catch (\Throwable $e) {
                $error = $this->errorFactory->create($e, ErrorStage::FieldProcessing, $context, $field);

                if (InvalidFieldPolicy::Error === $field->onInvalid || !$error->isValidation()) {
                    $errors[] = $error;
                    $report->addError($error);
                    continue;
                }

                $warnings[] = $error;

                match ($field->onInvalid) {
                    InvalidFieldPolicy::Null => $context->set($field->reference, null),
                    InvalidFieldPolicy::Keep => $context->set($field->reference, self::invalidValue($e)),
                    default => $skipReason ??= new SkipReason(
                        self::INVALID_FIELD_SKIP_REASON,
                        sprintf('The value of the field "%s" is invalid: %s', $field->reference, $error->message),
                        ['field' => $field->reference, 'code' => $error->errorCode->value],
                    ),
                };
            }
        }

        return [] === $errors ? $skipReason : null;
    }

    /**
     * The value given to the failing step of a field, null when it is unknown.
     */
    private static function invalidValue(\Throwable $exception): mixed
    {
        for ($current = $exception; null !== $current; $current = $current->getPrevious()) {
            if ($current instanceof InvalidFieldValueException || $current instanceof UnsupportedFieldValueException) {
                return $current->value();
            }
        }

        return null;
    }

    private function writeRow(ProcessedRow $row, ContextInterface $context, EtlReport $report): bool
    {
        try {
            $this->writer->write($row, $context);
            $report->incrementWrittenRows();

            return true;
        } catch (\Throwable $e) {
            $error = $this->errorFactory->create($e, ErrorStage::Writing, $context);

            if ($this->stopOnWriteError) {
                $report->markFatal($error);
            } else {
                $report->addError($error);
            }

            return false;
        }
    }

    /**
     * @param array<string, mixed> $options
     */
    private function openWriter(DatasetInterface $dataset, array $options, EtlReport $report): bool
    {
        if (!$this->writer instanceof LifecycleAwareWriterInterface) {
            return true;
        }

        try {
            $this->writer->open($dataset, $options);
        } catch (\Throwable $e) {
            $report->markFatal(self::technicalError($e, ErrorStage::Writing, EtlErrorCode::WriterFailed));

            return false;
        }

        return true;
    }

    private function closeWriter(EtlReport $report): void
    {
        if (!$this->writer instanceof LifecycleAwareWriterInterface) {
            return;
        }

        try {
            $this->writer->close($report);
        } catch (\Throwable $e) {
            $error = self::technicalError($e, ErrorStage::Writing, EtlErrorCode::WriterFailed);

            // The first fatal error is kept: it explains why the run was aborted
            if ($report->hasFatalError()) {
                $report->addError($error);
            } else {
                $report->markFatal($error);
            }
        }
    }

    /**
     * @param \Closure(PipelineObserverInterface): void $notification
     */
    private function notify(EtlReport $report, \Closure $notification): void
    {
        foreach ($this->observers as $observer) {
            try {
                $notification($observer);
            } catch (\Throwable $e) {
                $report->addError(self::technicalError($e, ErrorStage::Observer, EtlErrorCode::ObserverFailed));
            }
        }
    }

    private static function technicalError(\Throwable $exception, ErrorStage $stage, EtlErrorCode $code): EtlError
    {
        return new EtlError(
            errorCode: $code,
            type: ErrorType::Technical,
            stage: $stage,
            message: $exception->getMessage(),
            errorParameters: ['exception' => $exception::class],
            exceptionClass: $exception::class,
        );
    }
}
