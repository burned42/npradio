<?php

declare(strict_types=1);

namespace Tests\Unit\Stream\Radio;

use App\DataFetcher\HttpDataFetcherInterface;
use App\Stream\Radio\MetalOnly;
use App\Stream\StreamInfo;
use Codeception\Stub;
use Dom\HTMLDocument;
use InvalidArgumentException;
use RuntimeException;
use Tests\Support\UnitTester;

final class MetalOnlyCest
{
    private HttpDataFetcherInterface $httpDataFetcher;
    private HttpDataFetcherInterface $httpDataFetcherNotOnAir;
    private HttpDataFetcherInterface $httpDataFetcherOnAir;

    public function _before(): void
    {
        $httpDataFetcher = Stub::makeEmpty(
            HttpDataFetcherInterface::class,
            ['getHtmlDom' => static fn () => HTMLDocument::createFromFile(
                __DIR__.'/../../TestSamples/MetalOnlySample.html',
                LIBXML_NOERROR,
            )],
        );
        $this->httpDataFetcher = $httpDataFetcher;

        $httpDataFetcherNotOnAir = Stub::makeEmpty(
            HttpDataFetcherInterface::class,
            ['getHtmlDom' => static fn () => HTMLDocument::createFromFile(
                __DIR__.'/../../TestSamples/MetalOnlySampleNotOnAir.html',
                LIBXML_NOERROR,
            )],
        );
        $this->httpDataFetcherNotOnAir = $httpDataFetcherNotOnAir;

        $httpDataFetcherOnAir = Stub::makeEmpty(
            HttpDataFetcherInterface::class,
            ['getHtmlDom' => static fn () => HTMLDocument::createFromFile(
                __DIR__.'/../../TestSamples/MetalOnlySampleOnAir.html',
                LIBXML_NOERROR,
            )],
        );
        $this->httpDataFetcherOnAir = $httpDataFetcherOnAir;
    }

    public function canInstantiate(UnitTester $I): void
    {
        $mo = new MetalOnly($this->httpDataFetcher);

        $I->assertInstanceOf(MetalOnly::class, $mo);
    }

    public function testRadioNameSet(UnitTester $I): void
    {
        $I->assertNotEmpty(MetalOnly::getRadioName());
    }

    public function testStreamsSet(UnitTester $I): void
    {
        $I->assertNotEmpty(new MetalOnly($this->httpDataFetcher)->getAvailableStreams());
    }

    public function testGetStreamInfo(UnitTester $I): void
    {
        $mo = new MetalOnly($this->httpDataFetcher);

        foreach ($mo->getAvailableStreams() as $streamName) {
            $info = $mo->getStreamInfo($streamName);
            $I->assertInstanceOf(StreamInfo::class, $info);

            $I->assertIsString($info->radioName);
            $I->assertIsString($info->streamName);
            $I->assertIsString($info->homepageUrl);
            $I->assertIsString($info->streamUrl);
        }
    }

    public function testGetInfoOnAir(UnitTester $I): void
    {
        $mo = new MetalOnly($this->httpDataFetcherOnAir);

        foreach ($mo->getAvailableStreams() as $streamName) {
            $info = $mo->getStreamInfo($streamName);

            $I->assertNotNull($info->moderator);
            $I->assertNotNull($info->show);
            $I->assertNotNull($info->genre);

            $I->assertNotNull($info->artist);
            $I->assertNotNull($info->track);
        }
    }

    public function testGetInfoNotOnAir(UnitTester $I): void
    {
        $mo = new MetalOnly($this->httpDataFetcherNotOnAir);

        foreach ($mo->getAvailableStreams() as $streamName) {
            $info = $mo->getStreamInfo($streamName);

            $I->assertNull($info->moderator);
            $I->assertNull($info->show);
            $I->assertNull($info->genre);
        }
    }

    public function testGetStreamInfoExceptionOnInvalidStreamName(UnitTester $I): void
    {
        $httpDataFetcher = Stub::makeEmpty(HttpDataFetcherInterface::class);
        $s = new MetalOnly($httpDataFetcher);

        $I->expectThrowable(
            new InvalidArgumentException('Invalid stream name given: foobar'),
            static fn () => $s->getStreamInfo('foobar'),
        );
    }

    public function testHttpDataFetcherException(UnitTester $I): void
    {
        $httpDataFetcher = Stub::makeEmpty(HttpDataFetcherInterface::class, ['getHtmlDom' => static function () {
            throw new RuntimeException('test');
        }]);
        $s = new MetalOnly($httpDataFetcher);

        $streamName = array_first($s->getAvailableStreams());

        $streamInfo = $s->getStreamInfo($streamName);

        $I->assertSame($streamName, $streamInfo->streamName);
    }
}
