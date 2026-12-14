<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Tests\Documentation;

use Ang3\Component\ETL\Bridge\Normalizer\NormalizerTransformers;
use Ang3\Component\ETL\Contract\ContextInterface;
use Ang3\Component\ETL\Dataset\Dataset;
use Ang3\Component\ETL\Error\EtlError;
use Ang3\Component\ETL\Metadata\ComponentMetadata;
use Ang3\Component\ETL\Metadata\FieldMetadata;
use Ang3\Component\ETL\Metadata\FieldSourceMetadata;
use Ang3\Component\ETL\Metadata\FieldTargetMetadata;
use Ang3\Component\ETL\Pipeline\PipelineBuilder;
use Ang3\Component\ETL\Result\ProcessedRow;
use Ang3\Component\ETL\Writer\CallbackWriter;
use PHPUnit\Framework\TestCase;

/**
 * Keeps the example of docs/en/getting-started.md (and its French translation) working.
 */
final class GettingStartedTest extends TestCase
{
    public function testTheGettingStartedExample(): void
    {
        $fields = [
            new FieldMetadata(
                reference: 'reference',
                source: new FieldSourceMetadata(key: 'Order ID', aliases: ['order_id'], required: true),
                target: new FieldTargetMetadata('order', 'reference'),
                steps: [new ComponentMetadata('clean')],
            ),
            new FieldMetadata(
                reference: 'amount',
                source: new FieldSourceMetadata('Total'),
                target: new FieldTargetMetadata('order', 'amount'),
                steps: [new ComponentMetadata('number', ['decimal_separator' => ',', 'precision' => 2, 'output' => 'string'])],
            ),
            new FieldMetadata(
                reference: 'ordered_at',
                source: new FieldSourceMetadata('Order date'),
                target: new FieldTargetMetadata('order', 'ordered_at'),
                steps: [new ComponentMetadata('date', ['formats' => ['d/m/Y', 'd/m/Y H:i'], 'timezone' => 'Europe/Paris'])],
            ),
        ];

        $rows = [
            ['order_id' => ' A-001 ', 'Total' => '1 234,50', 'Order date' => '15/01/2024'],
            ['order_id' => 'A-002', 'Total' => 'abc', 'Order date' => '31/02/2024'],
        ];
        $dataset = Dataset::fromArrays($fields, $rows, firstSourceLineNumber: 2);

        $valid = [];
        $errors = [];
        $writer = new CallbackWriter(static function (ProcessedRow $row, ContextInterface $context) use (&$valid, &$errors): void {
            if ($row->isValid()) {
                $valid[] = $row->output->all();

                return;
            }

            foreach ($row->errors as $error) {
                $errors[] = [$row->sourceLineNumber, $error->fieldReference(), $error->errorCode->value];
            }
        });

        $report = NormalizerTransformers::register(PipelineBuilder::create()->writer($writer))->buildEngine()->process($dataset);

        self::assertSame(2, $report->processedRows());
        self::assertSame(1, $report->validRows());
        self::assertSame(1, $report->invalidRows());
        self::assertSame('A-001', $valid[0]['reference']);
        self::assertSame('1234.50', $valid[0]['amount']);
        self::assertInstanceOf(\DateTimeImmutable::class, $valid[0]['ordered_at']);
        self::assertSame('2024-01-15T00:00:00+01:00', $valid[0]['ordered_at']->format(\DateTimeInterface::ATOM));
        self::assertSame([[3, 'amount', 'invalid_number'], [3, 'ordered_at', 'invalid_date']], $errors);
        self::assertContainsOnlyInstancesOf(EtlError::class, $report->sampleErrors());
    }
}
