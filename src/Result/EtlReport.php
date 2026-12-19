<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Result;

use Ang3\Component\ETL\Configuration\ConfigurationViolation;
use Ang3\Component\ETL\Error\EtlError;
use Ang3\Component\ETL\Structure\StructureReport;

/**
 * Outcome of a run: row counters, error counters, a capped sample of errors, the fatal error and the configuration
 * violations.
 *
 * Every counter is bounded by the number of distinct codes, fields or reasons, never by the number of rows: the memory
 * used does not grow with the data. The full persistence of the errors is the job of the writer.
 */
final class EtlReport
{
    /**
     * @var list<EtlError>
     */
    private array $sampleErrors = [];

    private int $processedRows = 0;
    private int $validRows = 0;
    private int $invalidRows = 0;
    private int $skippedRows = 0;
    private int $writtenRows = 0;
    private int $errorCount = 0;
    private int $warningCount = 0;
    private int $rowsWithWarnings = 0;

    /**
     * @var array<string, int>
     */
    private array $warningCountsByCode = [];

    /**
     * @var array<string, int>
     */
    private array $warningCountsByField = [];

    /**
     * @var list<EtlError>
     */
    private array $sampleWarnings = [];

    /**
     * @var array<string, int>
     */
    private array $errorCountsByCode = [];

    /**
     * @var array<string, int>
     */
    private array $errorCountsByAppCode = [];

    /**
     * @var array<string, int>
     */
    private array $errorCountsByField = [];

    /**
     * @var array<string, int>
     */
    private array $errorCountsByStage = [];

    /**
     * @var array<string, int>
     */
    private array $errorCountsByType = [];

    /**
     * @var array<string, int>
     */
    private array $invalidRowCountsByCode = [];

    /**
     * @var array<string, int>
     */
    private array $skippedRowCountsByReason = [];

    /**
     * @var list<ConfigurationViolation>
     */
    private array $configurationViolations = [];

    private ?StructureReport $structureReport = null;
    private ?EtlError $fatalError = null;
    private ?\DateTimeImmutable $startedAt = null;
    private ?\DateTimeImmutable $finishedAt = null;

    /**
     * @param int $maxSampleErrors maximum number of errors kept as samples: the memory used does not grow with the number of rows
     */
    public function __construct(private readonly int $maxSampleErrors = 100)
    {
    }

    public function markStarted(?\DateTimeImmutable $at = null): void
    {
        $this->startedAt = $at ?? new \DateTimeImmutable();
    }

    public function markFinished(?\DateTimeImmutable $at = null): void
    {
        $this->finishedAt = $at ?? new \DateTimeImmutable();
    }

    public function incrementProcessedRows(): void
    {
        ++$this->processedRows;
    }

    public function incrementValidRows(): void
    {
        ++$this->validRows;
    }

    /**
     * @param list<EtlError> $errors errors of the row: each distinct code counts the row once
     */
    public function incrementInvalidRows(array $errors = []): void
    {
        ++$this->invalidRows;

        $codes = array_unique(array_map(static fn (EtlError $error): string => $error->errorCode->value, $errors));

        foreach ($codes as $code) {
            $this->invalidRowCountsByCode[$code] = ($this->invalidRowCountsByCode[$code] ?? 0) + 1;
        }
    }

    public function incrementSkippedRows(?SkipReason $reason = null): void
    {
        ++$this->skippedRows;

        if (null !== $reason) {
            $this->skippedRowCountsByReason[$reason->code] = ($this->skippedRowCountsByReason[$reason->code] ?? 0) + 1;
        }
    }

    public function incrementWrittenRows(): void
    {
        ++$this->writtenRows;
    }

    /**
     * @param list<ConfigurationViolation> $violations
     */
    public function setConfigurationViolations(array $violations): void
    {
        $this->configurationViolations = $violations;
    }

    public function setStructureReport(StructureReport $structureReport): void
    {
        $this->structureReport = $structureReport;
    }

    public function addError(EtlError $error): void
    {
        ++$this->errorCount;
        self::increment($this->errorCountsByCode, $error->errorCode->value);
        self::increment($this->errorCountsByStage, $error->stage->value);
        self::increment($this->errorCountsByType, $error->type->value);

        if (null !== $error->appCode) {
            self::increment($this->errorCountsByAppCode, $error->appCode);
        }

        if (null !== $error->fieldReference()) {
            self::increment($this->errorCountsByField, $error->fieldReference());
        }

        if (\count($this->sampleErrors) < $this->maxSampleErrors) {
            $this->sampleErrors[] = $error;
        }
    }

    /**
     * Records the errors which did not invalidate a row, through the policy of their field (InvalidFieldPolicy).
     *
     * @param list<EtlError> $warnings warnings of a single row
     */
    public function addWarnings(array $warnings): void
    {
        if ([] === $warnings) {
            return;
        }

        ++$this->rowsWithWarnings;

        foreach ($warnings as $warning) {
            ++$this->warningCount;
            self::increment($this->warningCountsByCode, $warning->errorCode->value);

            if (null !== $warning->fieldReference()) {
                self::increment($this->warningCountsByField, $warning->fieldReference());
            }

            if (\count($this->sampleWarnings) < $this->maxSampleErrors) {
                $this->sampleWarnings[] = $warning;
            }
        }
    }

    /**
     * Number of warnings: errors of fields which did not invalidate their row.
     */
    public function warningCount(): int
    {
        return $this->warningCount;
    }

    /**
     * Number of rows with at least one warning (valid or skipped rows).
     */
    public function rowsWithWarnings(): int
    {
        return $this->rowsWithWarnings;
    }

    public function hasWarnings(): bool
    {
        return $this->warningCount > 0;
    }

    /**
     * Number of warnings by error code (EtlErrorCode value), e.g. ['invalid_phone' => 4].
     *
     * @return array<string, int>
     */
    public function warningCountsByCode(): array
    {
        return $this->warningCountsByCode;
    }

    /**
     * Number of warnings by field reference.
     *
     * @return array<string, int>
     */
    public function warningCountsByField(): array
    {
        return $this->warningCountsByField;
    }

    /**
     * First warnings, capped like the error samples.
     *
     * @return list<EtlError>
     */
    public function sampleWarnings(): array
    {
        return $this->sampleWarnings;
    }

    public function markFatal(EtlError $error): void
    {
        $this->fatalError = $error;
        $this->addError($error);
    }

    public function processedRows(): int
    {
        return $this->processedRows;
    }

    public function validRows(): int
    {
        return $this->validRows;
    }

    public function invalidRows(): int
    {
        return $this->invalidRows;
    }

    /**
     * Rows excluded by a row filter: neither valid nor invalid.
     */
    public function skippedRows(): int
    {
        return $this->skippedRows;
    }

    /**
     * Rows accepted by the writer (a batch writer may not have flushed them yet).
     */
    public function writtenRows(): int
    {
        return $this->writtenRows;
    }

    /**
     * Share of invalid rows among the rows which were not skipped, between 0 and 1 (0 when there is none).
     */
    public function invalidRatio(): float
    {
        $considered = $this->validRows + $this->invalidRows;

        return $considered > 0 ? $this->invalidRows / $considered : 0.0;
    }

    public function errorCount(): int
    {
        return $this->errorCount;
    }

    public function hasErrors(): bool
    {
        return $this->errorCount > 0;
    }

    /**
     * Number of errors by error code (EtlErrorCode value), e.g. ['invalid_date' => 12].
     *
     * @return array<string, int>
     */
    public function errorCountsByCode(): array
    {
        return $this->errorCountsByCode;
    }

    /**
     * Number of errors by application code, for the errors carrying one.
     *
     * @return array<string, int>
     */
    public function errorCountsByAppCode(): array
    {
        return $this->errorCountsByAppCode;
    }

    /**
     * Number of errors by field reference, for the errors related to a field.
     *
     * @return array<string, int>
     */
    public function errorCountsByField(): array
    {
        return $this->errorCountsByField;
    }

    /**
     * Number of errors by stage (ErrorStage value), e.g. ['field_transformation' => 12, 'writing' => 1].
     *
     * @return array<string, int>
     */
    public function errorCountsByStage(): array
    {
        return $this->errorCountsByStage;
    }

    /**
     * Number of errors by type: "validation" (the data) and "technical" (the engine, the configuration, a bug).
     *
     * @return array<string, int>
     */
    public function errorCountsByType(): array
    {
        return $this->errorCountsByType;
    }

    /**
     * Number of invalid rows by error code: a row counts once per distinct code, e.g. ['invalid_date' => 10].
     *
     * @return array<string, int>
     */
    public function invalidRowCountsByCode(): array
    {
        return $this->invalidRowCountsByCode;
    }

    /**
     * Number of skipped rows by skip reason code, e.g. ['blank_row' => 3].
     *
     * @return array<string, int>
     */
    public function skippedRowCountsByReason(): array
    {
        return $this->skippedRowCountsByReason;
    }

    /**
     * Every violation found when the configuration was validated before processing (empty when it was valid).
     *
     * @return list<ConfigurationViolation>
     */
    public function configurationViolations(): array
    {
        return $this->configurationViolations;
    }

    /**
     * The validation of the structure of the data, when its columns were known before the first row.
     */
    public function structureReport(): ?StructureReport
    {
        return $this->structureReport;
    }

    public function hasFatalError(): bool
    {
        return null !== $this->fatalError;
    }

    public function fatalError(): ?EtlError
    {
        return $this->fatalError;
    }

    /**
     * Returns only a limited sample of errors.
     *
     * Full error persistence should be handled by a writer or error sink.
     *
     * @return list<EtlError>
     */
    public function sampleErrors(): array
    {
        return $this->sampleErrors;
    }

    public function startedAt(): ?\DateTimeImmutable
    {
        return $this->startedAt;
    }

    public function finishedAt(): ?\DateTimeImmutable
    {
        return $this->finishedAt;
    }

    /**
     * Duration of the run in seconds, once finished.
     */
    public function duration(): ?float
    {
        if (null === $this->startedAt || null === $this->finishedAt) {
            return null;
        }

        return (float) $this->finishedAt->format('U.u') - (float) $this->startedAt->format('U.u');
    }

    /**
     * @param array<string, int> $counts
     */
    private static function increment(array &$counts, string $key): void
    {
        $counts[$key] = ($counts[$key] ?? 0) + 1;
    }
}
