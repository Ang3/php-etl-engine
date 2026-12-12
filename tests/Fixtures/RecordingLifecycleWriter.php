<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Tests\Fixtures;

use Ang3\Component\ETL\Contract\ContextInterface;
use Ang3\Component\ETL\Contract\DatasetInterface;
use Ang3\Component\ETL\Contract\LifecycleAwareWriterInterface;
use Ang3\Component\ETL\Result\EtlReport;
use Ang3\Component\ETL\Result\ProcessedRow;

final class RecordingLifecycleWriter implements LifecycleAwareWriterInterface
{
    /**
     * @param list<string> $log shared log of the events, to check the order of the calls
     */
    public function __construct(
        public array &$log,
        private readonly ?string $failOn = null,
    ) {
    }

    public function open(DatasetInterface $dataset, array $options): void
    {
        $this->log[] = 'writer.open';
        $this->failIf('open');
    }

    public function write(ProcessedRow $row, ContextInterface $context): void
    {
        $this->log[] = 'writer.write#'.$row->rowIndex;
        $this->failIf('write');
    }

    public function close(EtlReport $report): void
    {
        $this->log[] = 'writer.close'.($report->hasFatalError() ? '(aborted)' : '');
        $this->failIf('close');
    }

    private function failIf(string $method): void
    {
        if ($method === $this->failOn) {
            throw new \RuntimeException(sprintf('The writer failed on %s.', $method));
        }
    }
}
