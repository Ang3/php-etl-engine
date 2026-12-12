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

    /**
     * @var list<ConfigurationViolation>
     */
    private array $configurationViolations = [];

    private ?EtlError $fatalError = null;

    /**
     * @param int $maxSampleErrors maximum number of errors kept as samples: the memory used does not grow with the number of rows
     */
    public function __construct(private readonly int $maxSampleErrors = 100)
    {
    }

    public function incrementProcessedRows(): void
    {
        ++$this->processedRows;
    }

    public function incrementValidRows(): void
    {
        ++$this->validRows;
    }

    public function incrementInvalidRows(): void
    {
        ++$this->invalidRows;
    }

    public function incrementSkippedRows(): void
    {
        ++$this->skippedRows;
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

    /**
     * Every violation found when the configuration was validated before processing (empty when it was valid).
     *
     * @return list<ConfigurationViolation>
     */
    public function configurationViolations(): array
    {
        return $this->configurationViolations;
    }

    public function addError(EtlError $error): void
    {
        ++$this->errorCount;

        if (count($this->sampleErrors) < $this->maxSampleErrors) {
            $this->sampleErrors[] = $error;
        }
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

    public function writtenRows(): int
    {
        return $this->writtenRows;
    }

    public function errorCount(): int
    {
        return $this->errorCount;
    }

    public function hasErrors(): bool
    {
        return $this->errorCount > 0;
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
}
