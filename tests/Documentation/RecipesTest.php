<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Tests\Documentation;

use Ang3\Component\ETL\Bridge\Normalizer\NormalizerTransformers;
use Ang3\Component\ETL\Contract\Enum\FilterPhase;
use Ang3\Component\ETL\Dataset\Dataset;
use Ang3\Component\ETL\Definition\Definition;
use Ang3\Component\ETL\Metadata\ComponentMetadata;
use Ang3\Component\ETL\Metadata\FieldMetadata;
use Ang3\Component\ETL\Metadata\FieldSourceMetadata;
use Ang3\Component\ETL\Metadata\FieldTargetMetadata;
use Ang3\Component\ETL\Metadata\RowFilterMetadata;
use Ang3\Component\ETL\Observer\ProgressObserver;
use Ang3\Component\ETL\Pipeline\PipelineBuilder;
use Ang3\Component\ETL\Result\EtlReport;
use Ang3\Component\ETL\Transformer\ChainTransformer;
use Ang3\Component\ETL\Writer\AbstractBatchWriter;
use PHPUnit\Framework\TestCase;

/**
 * Keeps the main recipe of docs/en/recipes.md (and its French translation) working.
 */
final class RecipesTest extends TestCase
{
    public function testFromACsvFileToAStagingTable(): void
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'etl');
        file_put_contents($path, implode("\n", [
            "\u{FEFF}Order ID;Customer;Email;Phone;Total;Order date",
            ' A-001 ;ACME;contact@acme.test;;1 234,50;15/01/2024',
            ';;;;;',
            'A-002;Globex;;;12,00;31/02/2024',
            'A-003;Initech;;;10,00;16/01/2024',
            'A-004;Umbrella;;0102030405;0,00;17/01/2024',
            'TOTAL;;;;1 256,50;',
        ]));

        // 1. Read the file lazily: the columns first, then one row at a time
        $handle = fopen($path, 'rb');
        self::assertIsResource($handle);
        $columns = array_map('strval', (array) fgetcsv($handle, separator: ';', escape: ''));
        $rows = (static function () use ($handle, $columns): \Generator {
            while (false !== ($line = fgetcsv($handle, separator: ';', escape: ''))) {
                yield array_combine($columns, array_pad($line, \count($columns), null));
            }

            fclose($handle);
        })();

        // 2. Describe the expected data
        $definition = new Definition(
            fields: [
                new FieldMetadata('reference', new FieldSourceMetadata('Order ID', required: true), new FieldTargetMetadata('order', 'reference'), [new ComponentMetadata('clean')]),
                new FieldMetadata('customer', new FieldSourceMetadata('Customer', required: true), new FieldTargetMetadata('order', 'customer'), [new ComponentMetadata('clean')]),
                new FieldMetadata('email', new FieldSourceMetadata('Email'), new FieldTargetMetadata('order', 'email'), [new ComponentMetadata('clean'), new ComponentMetadata('case', ['mode' => 'lower'])]),
                new FieldMetadata('phone', new FieldSourceMetadata('Phone'), new FieldTargetMetadata('order', 'phone'), [new ComponentMetadata('clean')]),
                new FieldMetadata('total', new FieldSourceMetadata('Total', ['Amount']), new FieldTargetMetadata('order', 'total'), [new ComponentMetadata('decimal_amount')]),
                new FieldMetadata('ordered_at', new FieldSourceMetadata('Order date'), new FieldTargetMetadata('order', 'ordered_at'), [new ComponentMetadata('date', ['formats' => ['d/m/Y'], 'timezone' => 'Europe/Paris'])]),
            ],
            filters: [
                RowFilterMetadata::create('blank_row'),
                RowFilterMetadata::create('value', ['field' => 'Order ID', 'operator' => 'equals', 'value' => 'total', 'code' => 'total_line']),
                RowFilterMetadata::create('value', ['field' => 'total', 'operator' => 'equals', 'value' => '0.00', 'code' => 'zero_total'], FilterPhase::AfterFields),
            ],
            validators: [
                new ComponentMetadata('at_least_one', ['fields' => ['email', 'phone']]),
            ],
        );

        // 3. Store every processed row, by batches
        $writer = new class extends AbstractBatchWriter {
            /**
             * @var list<array<string, mixed>>
             */
            public array $table = [];

            public function __construct()
            {
                parent::__construct(batchSize: 2);
            }

            protected function flush(array $rows): void
            {
                foreach ($rows as $row) {
                    $this->table[] = [
                        'line' => $row->sourceLineNumber,
                        'status' => $row->status->value,
                        'data' => $row->isValid() ? $row->output->all() : null,
                        'errors' => array_map(static fn ($error): string => $error->errorCode->value, $row->errors),
                        'skip_reason' => $row->skipReason?->code,
                    ];
                }
            }
        };

        // 4. Build the pipeline, with a reusable preset for the amounts
        $builder = NormalizerTransformers::register(PipelineBuilder::create()->writer($writer));
        $builder->addTransformer(ChainTransformer::fromRegistry('decimal_amount', [
            new ComponentMetadata('clean'),
            new ComponentMetadata('number', ['decimal_separator' => ',', 'precision' => 2, 'output' => 'string']),
        ], $builder->getTransformers()));
        $progress = [];
        $builder->addObserver(new ProgressObserver(static function (EtlReport $report, bool $finished) use (&$progress): void {
            $progress[] = [$report->processedRows(), $finished];
        }, interval: 2));

        $report = $builder->buildEngine()->process(Dataset::fromArrays($definition, $rows, firstSourceLineNumber: 2, columns: $columns));

        // 5. Decide
        self::assertFalse($report->hasFatalError());
        // The byte order mark of the file sticks to the first column name: the tolerant lookup still finds it
        self::assertSame("\u{FEFF}Order ID", $report->structureReport()?->columnOf('reference'));
        self::assertTrue($report->structureReport()?->isValid());
        self::assertSame(6, $report->processedRows());
        self::assertSame(1, $report->validRows());
        self::assertSame(2, $report->invalidRows());
        self::assertSame(3, $report->skippedRows());
        self::assertSame(['blank_row' => 1, 'zero_total' => 1, 'total_line' => 1], $report->skippedRowCountsByReason());
        self::assertSame(['invalid_date' => 1, 'row_validation_failed' => 1], $report->invalidRowCountsByCode());
        self::assertEqualsWithDelta(2 / 3, $report->invalidRatio(), 0.0001);
        self::assertSame([[2, false], [4, false], [6, false], [6, true]], $progress);

        self::assertSame(['line' => 2, 'status' => 'valid', 'errors' => [], 'skip_reason' => null], array_diff_key($writer->table[0], ['data' => true]));
        self::assertSame('A-001', $writer->table[0]['data']['reference']);
        self::assertSame('1234.50', $writer->table[0]['data']['total']);
        self::assertSame(['invalid_date', 'row_validation_failed'], [...$writer->table[2]['errors'], ...$writer->table[3]['errors']]);
        self::assertCount(6, $writer->table);

        @unlink($path);
    }
}
