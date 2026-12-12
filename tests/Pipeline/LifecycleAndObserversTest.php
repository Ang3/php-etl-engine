<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Tests\Pipeline;

use Ang3\Component\ETL\Contract\DatasetInterface;
use Ang3\Component\ETL\Contract\Enum\ErrorStage;
use Ang3\Component\ETL\Contract\Enum\ErrorType;
use Ang3\Component\ETL\Contract\Enum\EtlErrorCode;
use Ang3\Component\ETL\Contract\WriterInterface;
use Ang3\Component\ETL\Dataset\Dataset;
use Ang3\Component\ETL\Metadata\ComponentMetadata;
use Ang3\Component\ETL\Metadata\FieldMetadata;
use Ang3\Component\ETL\Metadata\IndexedRowMetadata;
use Ang3\Component\ETL\Pipeline\PipelineBuilder;
use Ang3\Component\ETL\Result\EtlReport;
use Ang3\Component\ETL\Tests\Fixtures\RecordingLifecycleWriter;
use Ang3\Component\ETL\Tests\Fixtures\RecordingObserver;
use PHPUnit\Framework\TestCase;

final class LifecycleAndObserversTest extends TestCase
{
    /**
     * @var list<string>
     */
    private array $log = [];

    public function testRunOrder(): void
    {
        $report = $this->runPipeline(new RecordingLifecycleWriter($this->log));

        self::assertFalse($report->hasFatalError());
        self::assertSame([
            'observer.start',
            'writer.open',
            'writer.write#0',
            'observer.row#0(1 processed)',
            'writer.write#1',
            'observer.row#1(2 processed)',
            'writer.close',
            'observer.finish',
        ], $this->log);
    }

    public function testWriterIsClosedAsAbortedWhenTheSourceBreaks(): void
    {
        $rows = (static function (): \Generator {
            yield new IndexedRowMetadata(['a' => 'x'], 0);

            throw new \RuntimeException('The source is broken.');
        })();

        $report = $this->runPipeline(new RecordingLifecycleWriter($this->log), new Dataset([new FieldMetadata('a')], $rows));

        self::assertSame(ErrorStage::Pipeline, $report->fatalError()?->stage);
        self::assertSame(['observer.start', 'writer.open', 'writer.write#0', 'observer.row#0(1 processed)', 'writer.close(aborted)', 'observer.finish'], $this->log);
    }

    public function testWriterIsClosedAsAbortedWhenAWriteErrorStopsTheRun(): void
    {
        $report = $this->runPipeline(new RecordingLifecycleWriter($this->log, failOn: 'write'), stopOnWriteError: true);

        self::assertSame(ErrorStage::Writing, $report->fatalError()?->stage);
        self::assertSame(['observer.start', 'writer.open', 'writer.write#0', 'observer.row#0(1 processed)', 'writer.close(aborted)', 'observer.finish'], $this->log);
    }

    public function testOpeningFailureAbortsTheRunWithoutClosing(): void
    {
        $report = $this->runPipeline(new RecordingLifecycleWriter($this->log, failOn: 'open'));

        self::assertSame(0, $report->processedRows());
        self::assertSame(ErrorStage::Writing, $report->fatalError()?->stage);
        self::assertSame(EtlErrorCode::WriterFailed, $report->fatalError()?->errorCode);
        self::assertSame('The writer failed on open.', $report->fatalError()?->message);
        self::assertSame(['observer.start', 'writer.open', 'observer.finish'], $this->log);
    }

    public function testClosingFailureIsFatal(): void
    {
        $report = $this->runPipeline(new RecordingLifecycleWriter($this->log, failOn: 'close'));

        self::assertSame(2, $report->writtenRows());
        self::assertSame(ErrorStage::Writing, $report->fatalError()?->stage);
        self::assertSame('The writer failed on close.', $report->fatalError()?->message);
    }

    public function testClosingFailureKeepsTheFirstFatalError(): void
    {
        $writer = new RecordingLifecycleWriter($this->log, failOn: 'close');
        $rows = (static function (): \Generator {
            yield new IndexedRowMetadata(['a' => 'x'], 0);

            throw new \RuntimeException('The source is broken.');
        })();

        $report = $this->runPipeline($writer, new Dataset([new FieldMetadata('a')], $rows));

        self::assertSame('The source is broken.', $report->fatalError()?->message);
        self::assertContains('The writer failed on close.', array_map(static fn ($error) => $error->message, $report->sampleErrors()));
    }

    public function testInvalidConfigurationDoesNotOpenTheWriter(): void
    {
        $dataset = Dataset::fromArrays([new FieldMetadata('a', steps: [new ComponentMetadata('missing')])], [['a' => 'x']]);

        $report = $this->runPipeline(new RecordingLifecycleWriter($this->log), $dataset);

        self::assertSame(ErrorStage::Configuration, $report->fatalError()?->stage);
        self::assertSame(['observer.start', 'observer.finish'], $this->log);
    }

    public function testObserverFailuresNeverCompromiseTheRun(): void
    {
        $failingObserverLog = [];
        $report = PipelineBuilder::create()
            ->writer(new RecordingLifecycleWriter($this->log))
            ->addObserver(new RecordingObserver($failingObserverLog, failing: true))
            ->addObserver(new RecordingObserver($this->log))
            ->build()
            ->process($this->makeDataset())
        ;

        self::assertFalse($report->hasFatalError());
        self::assertSame(2, $report->writtenRows());
        self::assertSame(4, $report->errorCount());

        foreach ($report->sampleErrors() as $error) {
            self::assertSame(ErrorStage::Observer, $error->stage);
            self::assertSame(EtlErrorCode::ObserverFailed, $error->errorCode);
            self::assertSame(ErrorType::Technical, $error->type);
        }

        // The next observers are still notified
        self::assertContains('observer.finish', $this->log);
    }

    public function testPlainWritersAreNotOpenedNorClosed(): void
    {
        $writer = new class implements WriterInterface {
            public int $written = 0;

            public function write(\Ang3\Component\ETL\Result\ProcessedRow $row, \Ang3\Component\ETL\Contract\ContextInterface $context): void
            {
                ++$this->written;
            }
        };

        $report = $this->runPipeline($writer);

        self::assertFalse($report->hasFatalError());
        self::assertSame(2, $writer->written);
    }

    private function runPipeline(WriterInterface $writer, ?DatasetInterface $dataset = null, bool $stopOnWriteError = false): EtlReport
    {
        return PipelineBuilder::create()
            ->writer($writer)
            ->addObserver(new RecordingObserver($this->log))
            ->stopOnWriteError($stopOnWriteError)
            ->build()
            ->process($dataset ?? $this->makeDataset())
        ;
    }

    private function makeDataset(): Dataset
    {
        return Dataset::fromArrays([new FieldMetadata('a')], [['a' => 'x'], ['a' => 'y']]);
    }
}
