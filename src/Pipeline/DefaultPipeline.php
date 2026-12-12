<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Pipeline;

use Ang3\Component\ETL\Contract\ConfigurationValidatorInterface;
use Ang3\Component\ETL\Contract\ContextFactoryInterface;
use Ang3\Component\ETL\Contract\ContextInterface;
use Ang3\Component\ETL\Contract\DatasetInterface;
use Ang3\Component\ETL\Contract\Enum\ErrorStage;
use Ang3\Component\ETL\Contract\Enum\ErrorType;
use Ang3\Component\ETL\Contract\Enum\EtlErrorCode;
use Ang3\Component\ETL\Contract\Enum\RowStatus;
use Ang3\Component\ETL\Contract\ErrorFactoryInterface;
use Ang3\Component\ETL\Contract\FieldProcessorInterface;
use Ang3\Component\ETL\Contract\OutputRowFactoryInterface;
use Ang3\Component\ETL\Contract\PipelineInterface;
use Ang3\Component\ETL\Contract\WriterInterface;
use Ang3\Component\ETL\Definition\Definition;
use Ang3\Component\ETL\Error\EtlError;
use Ang3\Component\ETL\Exception\InvalidConfigurationException;
use Ang3\Component\ETL\Metadata\FieldMetadata;
use Ang3\Component\ETL\Result\EtlReport;
use Ang3\Component\ETL\Result\ProcessedRow;

/**
 * Validates the configuration, then processes the rows one at a time and hands each of them to the writer.
 *
 * Rows are streamed: none is kept once written, so the memory used does not grow with the number of rows.
 * Use PipelineBuilder to create a pipeline with sensible defaults.
 */
readonly class DefaultPipeline implements PipelineInterface
{
    /**
     * @param bool $stopOnWriteError whether a writer failure aborts the run (by default it is reported and the run goes on)
     */
    public function __construct(
        private ConfigurationValidatorInterface $configurationValidator,
        private FieldProcessorInterface $fieldProcessor,
        private WriterInterface $writer,
        private ContextFactoryInterface $contextFactory,
        private OutputRowFactoryInterface $outputRowFactory,
        private ErrorFactoryInterface $errorFactory,
        private bool $stopOnWriteError = false,
    ) {
    }

    public function process(DatasetInterface $dataset, array $options = []): EtlReport
    {
        $report = new EtlReport();

        try {
            $this->doProcess($dataset, $options, $report);
        } catch (\Throwable $e) {
            $report->markFatal(new EtlError(
                errorCode: EtlErrorCode::UnexpectedError,
                type: ErrorType::Technical,
                stage: ErrorStage::Pipeline,
                message: $e->getMessage(),
                errorParameters: ['exception' => $e::class],
                exceptionClass: $e::class,
            ));
        }

        return $report;
    }

    /**
     * @param array<string, mixed> $options
     */
    private function doProcess(DatasetInterface $dataset, array $options, EtlReport $report): void
    {
        $definition = Definition::fromDataset($dataset);

        if (!$this->validateConfiguration($definition, $report)) {
            return;
        }

        foreach ($dataset->getRows() as $row) {
            $report->incrementProcessedRows();

            $output = $this->outputRowFactory->create();
            $context = $this->contextFactory->create($dataset, $row, $output, $options);
            $rowErrors = $this->processFields($definition->fields, $context, $report);
            $status = [] === $rowErrors ? RowStatus::Valid : RowStatus::Invalid;

            if (RowStatus::Valid === $status) {
                $report->incrementValidRows();
            } else {
                $report->incrementInvalidRows();
            }

            $processedRow = new ProcessedRow(
                input: $row,
                output: $output,
                status: $status,
                rowIndex: $context->rowIndex(),
                sourceLineNumber: $context->sourceLineNumber(),
                errors: $rowErrors,
            );

            try {
                $this->writer->write($processedRow, $context);
                $report->incrementWrittenRows();
            } catch (\Throwable $e) {
                $error = $this->errorFactory->create($e, ErrorStage::Writing, $context);

                if ($this->stopOnWriteError) {
                    $report->markFatal($error);

                    return;
                }

                $report->addError($error);
            }
        }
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
     * Processes every field of a row, collecting one error per failing field instead of failing fast.
     *
     * @param list<FieldMetadata> $fields
     *
     * @return list<EtlError>
     */
    private function processFields(array $fields, ContextInterface $context, EtlReport $report): array
    {
        $errors = [];

        foreach ($fields as $field) {
            try {
                $this->fieldProcessor->process($field, $context);
            } catch (\Throwable $e) {
                $error = $this->errorFactory->create($e, ErrorStage::FieldProcessing, $context, $field);
                $errors[] = $error;
                $report->addError($error);
            }
        }

        return $errors;
    }
}
