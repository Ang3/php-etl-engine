<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Tests\Transformer\Generic;

use Ang3\Component\ETL\Context\DefaultContext;
use Ang3\Component\ETL\Contract\DatasetInterface;
use Ang3\Component\ETL\Contract\Enum\EtlErrorCode;
use Ang3\Component\ETL\Contract\FieldTransformerInterface;
use Ang3\Component\ETL\Exception\EtlException;
use Ang3\Component\ETL\Exception\InvalidConfigurationException;
use Ang3\Component\ETL\Metadata\FieldMetadata;
use Ang3\Component\ETL\Metadata\RowMetadata;
use Ang3\Component\ETL\Transformer\Generic\AsciiTransformer;
use Ang3\Component\ETL\Transformer\Generic\BicTransformer;
use Ang3\Component\ETL\Transformer\Generic\CoalesceTransformer;
use Ang3\Component\ETL\Transformer\Generic\CountryTransformer;
use Ang3\Component\ETL\Transformer\Generic\CurrencyTransformer;
use Ang3\Component\ETL\Transformer\Generic\EmailTransformer;
use Ang3\Component\ETL\Transformer\Generic\HashTransformer;
use Ang3\Component\ETL\Transformer\Generic\IbanTransformer;
use Ang3\Component\ETL\Transformer\Generic\JsonTransformer;
use Ang3\Component\ETL\Transformer\Generic\KeepCharactersTransformer;
use Ang3\Component\ETL\Transformer\Generic\PadTransformer;
use Ang3\Component\ETL\Transformer\Generic\ReplaceTransformer;
use Ang3\Component\ETL\Transformer\Generic\SplitTransformer;
use Ang3\Component\ETL\Transformer\Generic\TruncateTransformer;
use Ang3\Component\ETL\Transformer\Generic\UrlTransformer;
use Ang3\Component\ETL\Transformer\Generic\UuidTransformer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class MoreGenericTransformersTest extends TestCase
{
    /**
     * @return iterable<string, array{FieldTransformerInterface, mixed, array<string, mixed>, mixed}>
     */
    public static function provideValues(): iterable
    {
        // email
        yield 'email lower-cased' => [new EmailTransformer(), ' John.Doe@Example.COM ', [], 'john.doe@example.com'];
        yield 'email domain only lower-cased' => [new EmailTransformer(), 'John.Doe@Example.COM', ['lowercase' => 'domain'], 'John.Doe@example.com'];
        yield 'email display name' => [new EmailTransformer(), 'John Doe <john@example.com>', [], 'john@example.com'];
        yield 'email mailto and punctuation' => [new EmailTransformer(), "mailto:john@example.com;\u{00A0}", [], 'john@example.com'];
        yield 'email first of several' => [new EmailTransformer(), 'a@example.com; b@example.com', ['multiple' => 'first'], 'a@example.com'];
        yield 'email list' => [new EmailTransformer(), 'a@example.com, b@example.com', ['multiple' => 'list'], ['a@example.com', 'b@example.com']];
        yield 'email unicode local part' => [new EmailTransformer(), 'élodie@example.com', [], 'élodie@example.com'];
        yield 'email invalid to null' => [new EmailTransformer(), 'not an email', ['on_invalid' => 'null', 'separators' => []], null];
        yield 'email blank' => [new EmailTransformer(), "\u{200B} ", [], null];

        // iban
        yield 'iban compact' => [new IbanTransformer(), 'fr76 3000 6000 0112 3456 7890 189', [], 'FR7630006000011234567890189'];
        yield 'iban print' => [new IbanTransformer(), 'IBAN: FR76-3000-6000-0112-3456-7890-189', ['format' => 'print'], 'FR76 3000 6000 0112 3456 7890 189'];
        yield 'iban other country' => [new IbanTransformer(), 'DE89 3704 0044 0532 0130 00', [], 'DE89370400440532013000'];
        yield 'iban invalid to null' => [new IbanTransformer(), 'FR7630006000011234567890188', ['on_invalid' => 'null'], null];

        // bic
        yield 'bic' => [new BicTransformer(), ' bnpa fr pp ', [], 'BNPAFRPP'];
        yield 'bic to 11' => [new BicTransformer(), 'BIC: BNPAFRPP', ['length' => '11'], 'BNPAFRPPXXX'];
        yield 'bic to 8' => [new BicTransformer(), 'BNPAFRPPXXX', ['length' => '8'], 'BNPAFRPP'];
        yield 'bic branch kept' => [new BicTransformer(), 'BNPAFRPPPAR', ['length' => '8'], 'BNPAFRPPPAR'];

        // url
        yield 'url scheme added' => [new UrlTransformer(), 'www.Example.COM/Path', [], 'https://www.example.com/Path'];
        yield 'url kept' => [new UrlTransformer(), 'http://example.com/a?b=c', [], 'http://example.com/a?b=c'];
        yield 'url invalid to null' => [new UrlTransformer(), 'ftp://example.com', ['on_invalid' => 'null'], null];

        // uuid
        yield 'uuid canonical' => [new UuidTransformer(), '{9F4E1C2A-8B3D-4F6A-9C1E-2D3B4A5C6D7E}', [], '9f4e1c2a-8b3d-4f6a-9c1e-2d3b4a5c6d7e'];
        yield 'uuid without dashes' => [new UuidTransformer(), 'urn:uuid:9f4e1c2a8b3d4f6a9c1e2d3b4a5c6d7e', ['case' => 'upper'], '9F4E1C2A-8B3D-4F6A-9C1E-2D3B4A5C6D7E'];
        yield 'uuid version' => [new UuidTransformer(), '9f4e1c2a-8b3d-4f6a-9c1e-2d3b4a5c6d7e', ['versions' => [7], 'on_invalid' => 'null'], null];

        // country
        yield 'country alpha-2' => [new CountryTransformer(), ' fr ', [], 'FR'];
        yield 'country alpha-3' => [new CountryTransformer(), 'deu', [], 'DE'];
        yield 'country to alpha-3' => [new CountryTransformer(), 'FR', ['output' => 'alpha3'], 'FRA'];
        yield 'country alias' => [new CountryTransformer(), 'Métropole', ['aliases' => ['metropole' => 'FR']], 'FR'];
        yield 'country not accepted' => [new CountryTransformer(), 'DE', ['countries' => ['FR'], 'on_invalid' => 'null'], null];

        // currency
        yield 'currency symbol' => [new CurrencyTransformer(), ' € ', [], 'EUR'];
        yield 'currency code' => [new CurrencyTransformer(), 'chf', [], 'CHF'];
        yield 'currency alias' => [new CurrencyTransformer(), 'Euros', [], 'EUR'];
        yield 'currency custom symbol' => [new CurrencyTransformer(), '$', ['symbols' => ['$' => 'CAD']], 'CAD'];

        // split
        yield 'split list' => [new SplitTransformer(), ' red ; green|| blue ', [], ['red', 'green', 'blue']];
        yield 'split index' => [new SplitTransformer(), 'red;green;blue', ['index' => -1], 'blue'];
        yield 'split missing index' => [new SplitTransformer(), 'red', ['index' => 3], null];
        yield 'split pattern' => [new SplitTransformer(), 'a1b22c', ['pattern' => '/\d+/'], ['a', 'b', 'c']];

        // truncate
        yield 'truncate' => [new TruncateTransformer(), 'Élodie Dupont', ['max_length' => 6], 'Élodie'];
        yield 'truncate ellipsis' => [new TruncateTransformer(), 'A long label to shorten', ['max_length' => 10, 'ellipsis' => '…'], 'A long la…'];
        yield 'truncate word boundary' => [new TruncateTransformer(), 'A long label to shorten', ['max_length' => 12, 'word_boundary' => true], 'A long label'];
        yield 'truncate short' => [new TruncateTransformer(), 'Short', ['max_length' => 10], 'Short'];

        // pad
        yield 'pad lost leading zero' => [new PadTransformer(), 1000, ['length' => 5], '01000'];
        yield 'pad right' => [new PadTransformer(), 'AB', ['length' => 4, 'character' => '-', 'side' => 'right'], 'AB--'];
        yield 'pad never truncates' => [new PadTransformer(), '123456', ['length' => 5], '123456'];

        // replace
        yield 'replace' => [new ReplaceTransformer(), 'Av. de la Gare', ['replacements' => ['Av.' => 'Avenue']], 'Avenue de la Gare'];
        yield 'replace case-insensitive' => [new ReplaceTransformer(), 'ST DENIS', ['replacements' => ['st ' => 'Saint '], 'case_sensitive' => false], 'Saint DENIS'];

        // ascii
        yield 'ascii' => [new AsciiTransformer(), 'Élodie Œuvre – Łódź', [], 'Elodie OEuvre - Lodz'];
        yield 'ascii remaining replaced' => [new AsciiTransformer(), 'Prix 10 € 日本', ['remaining' => 'replace'], 'Prix 10 ? ??'];

        // keep characters
        yield 'keep digits' => [new KeepCharactersTransformer(), 'N° 12-345 B', ['keep' => 'digits'], '12345'];
        yield 'keep alphanumeric with extra' => [new KeepCharactersTransformer(), 'Réf: AB-12/3', ['keep' => 'alphanumeric', 'extra' => '-'], 'RéfAB-123'];
        yield 'keep nothing' => [new KeepCharactersTransformer(), '---', ['keep' => 'digits'], null];

        // json
        yield 'json decode' => [new JsonTransformer(), '{"a":{"b":1}}', [], ['a' => ['b' => 1]]];
        yield 'json path' => [new JsonTransformer(), '{"address":{"city":"Paris"}}', ['path' => 'address.city'], 'Paris'];
        yield 'json missing path' => [new JsonTransformer(), '{"a":1}', ['path' => 'b.c'], null];
        yield 'json encode' => [new JsonTransformer(), ['a' => 'é/1'], ['mode' => 'encode'], '{"a":"é/1"}'];
        yield 'json invalid to null' => [new JsonTransformer(), '{broken', ['on_invalid' => 'null'], null];

        // hash
        yield 'hash' => [new HashTransformer(), 'abc', [], hash('sha256', 'abc')];
        yield 'hmac' => [new HashTransformer(), 'abc', ['algorithm' => 'sha1', 'key' => 'secret'], hash_hmac('sha1', 'abc', 'secret')];
    }

    /**
     * @param array<string, mixed> $options
     */
    #[DataProvider('provideValues')]
    public function testValues(FieldTransformerInterface $transformer, mixed $value, array $options, mixed $expected): void
    {
        self::assertSame($expected, $this->apply($transformer, $value, $options));
    }

    /**
     * @return iterable<string, array{FieldTransformerInterface, mixed, array<string, mixed>, EtlErrorCode}>
     */
    public static function provideErrors(): iterable
    {
        yield 'email invalid' => [new EmailTransformer(), 'john@', [], EtlErrorCode::InvalidEmail];
        yield 'email several' => [new EmailTransformer(), 'a@example.com b@example.com', [], EtlErrorCode::InvalidEmail];
        yield 'iban check digits' => [new IbanTransformer(), 'FR7630006000011234567890188', [], EtlErrorCode::InvalidIban];
        yield 'iban length' => [new IbanTransformer(), 'FR763000600001123456789018', [], EtlErrorCode::InvalidIban];
        yield 'iban country' => [new IbanTransformer(), 'DE89370400440532013000', ['countries' => ['FR']], EtlErrorCode::InvalidIban];
        yield 'bic structure' => [new BicTransformer(), 'BNP123', [], EtlErrorCode::InvalidBic];
        yield 'url invalid' => [new UrlTransformer(), 'http://', [], EtlErrorCode::InvalidUrl];
        yield 'uuid invalid' => [new UuidTransformer(), 'not-a-uuid', [], EtlErrorCode::InvalidUuid];
        yield 'country unknown' => [new CountryTransformer(), 'Atlantis', [], EtlErrorCode::InvalidCountry];
        yield 'currency unknown' => [new CurrencyTransformer(), 'peanuts', [], EtlErrorCode::InvalidCurrency];
        yield 'json invalid' => [new JsonTransformer(), '{broken', [], EtlErrorCode::InvalidJson];
    }

    /**
     * @param array<string, mixed> $options
     */
    #[DataProvider('provideErrors')]
    public function testErrors(FieldTransformerInterface $transformer, mixed $value, array $options, EtlErrorCode $code): void
    {
        try {
            $this->apply($transformer, $value, $options);
            self::fail('The transformation was expected to fail.');
        } catch (EtlException $exception) {
            self::assertSame($code, $exception->errorCode());
            self::assertSame($transformer->name(), $exception->errorParameters()['transformer']);
        }
    }

    public function testIbanCheckDigits(): void
    {
        self::assertTrue(IbanTransformer::hasValidCheckDigits('GB82WEST12345698765432'));
        self::assertFalse(IbanTransformer::hasValidCheckDigits('GB82WEST12345698765433'));
    }

    public function testCoalesceReadsTheOtherValuesOfTheRow(): void
    {
        $context = new DefaultContext($this->createStub(DatasetInterface::class), new RowMetadata(['Phone 1' => ' ', 'Phone 2' => '0102030405']), new RowMetadata(['mobile' => null]));
        $transformer = new CoalesceTransformer();
        $options = $transformer->optionsSchema()->resolve(['fields' => ['mobile', 'Phone 1', 'Phone 2']]);

        self::assertSame('0102030405', $transformer->transform('', $options, new FieldMetadata('phone'), $context));
        self::assertSame('0600000000', $transformer->transform('0600000000', $options, new FieldMetadata('phone'), $context));
        self::assertNull($transformer->transform(null, $transformer->optionsSchema()->resolve(['fields' => ['mobile']]), new FieldMetadata('phone'), $context));
    }

    public function testInvalidOptions(): void
    {
        foreach ([
            [new HashTransformer(), ['algorithm' => 'unknown']],
            [new TruncateTransformer(), ['max_length' => 0]],
            [new PadTransformer(), ['length' => 3, 'character' => '']],
            [new SplitTransformer(), ['pattern' => '/(']],
        ] as [$transformer, $options]) {
            try {
                $transformer->optionsSchema()->resolve($options);
                self::fail(sprintf('The options of "%s" were expected to be invalid.', $transformer->name()));
            } catch (InvalidConfigurationException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    /**
     * @param array<string, mixed> $options
     */
    private function apply(FieldTransformerInterface $transformer, mixed $value, array $options): mixed
    {
        $context = new DefaultContext($this->createStub(DatasetInterface::class), new RowMetadata(), new RowMetadata());

        return $transformer->transform($value, $transformer->optionsSchema()->resolve($options), new FieldMetadata('field'), $context);
    }
}
