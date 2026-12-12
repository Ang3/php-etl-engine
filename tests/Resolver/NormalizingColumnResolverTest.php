<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Tests\Resolver;

use Ang3\Component\ETL\Context\DefaultContext;
use Ang3\Component\ETL\Contract\DatasetInterface;
use Ang3\Component\ETL\Contract\Enum\ErrorStage;
use Ang3\Component\ETL\Contract\Enum\EtlErrorCode;
use Ang3\Component\ETL\Exception\AmbiguousColumnException;
use Ang3\Component\ETL\Metadata\FieldSourceMetadata;
use Ang3\Component\ETL\Metadata\RowMetadata;
use Ang3\Component\ETL\Resolver\NormalizingColumnResolver;
use PHPUnit\Framework\TestCase;

final class NormalizingColumnResolverTest extends TestCase
{
    private DatasetInterface $dataset;

    protected function setUp(): void
    {
        $this->dataset = $this->createStub(DatasetInterface::class);
    }

    public function testFindsTheColumnByItsExactOrNormalizedName(): void
    {
        $resolver = new NormalizingColumnResolver();
        $source = new FieldSourceMetadata('Order ID', ['Reference']);

        self::assertSame('Order ID', $resolver->resolve($source, $this->context(['Order ID' => 1])));
        self::assertSame(" ORDER\u{00A0}id ", $resolver->resolve($source, $this->context([" ORDER\u{00A0}id " => 1], new RowMetadata())));
    }

    public function testTheIndexIsComputedOncePerDatasetAndRecomputedForDifferentRows(): void
    {
        $resolver = new NormalizingColumnResolver();
        $source = new FieldSourceMetadata('Order ID');

        self::assertSame('ORDER ID', $resolver->resolve($source, $this->context(['ORDER ID' => 1, 'Total' => 2])));
        // Same dataset, other keys: this row is indexed on its own
        self::assertSame('order id', $resolver->resolve($source, $this->context(['order id' => 1, 'Total' => 2])));
        self::assertSame('Order  ID', $resolver->resolve($source, $this->context(['Order  ID' => 1])));
        self::assertNull($resolver->resolve($source, $this->context(['Other' => 1])));
    }

    public function testAmbiguousColumnsAreReported(): void
    {
        try {
            (new NormalizingColumnResolver())->resolve(new FieldSourceMetadata('Name'), $this->context(['NAME' => 'a', 'name ' => 'b']));
            self::fail('An exception was expected.');
        } catch (AmbiguousColumnException $exception) {
            self::assertSame(['NAME', 'name '], $exception->columns());
            self::assertSame('Name', $exception->candidate());
            self::assertSame(EtlErrorCode::AmbiguousColumn, $exception->errorCode());
            self::assertSame(ErrorStage::FieldResolution, $exception->stage());
        }
    }

    /**
     * @param array<string, mixed> $input
     */
    private function context(array $input, ?RowMetadata $output = null): DefaultContext
    {
        return new DefaultContext($this->dataset, new RowMetadata($input), $output ?? new RowMetadata());
    }
}
