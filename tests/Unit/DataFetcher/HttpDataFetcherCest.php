<?php

declare(strict_types=1);

namespace Tests\Unit\DataFetcher;

use App\DataFetcher\HttpDataFetcher;
use App\DataFetcher\HttpDataFetcherInterface;
use Dom\HTMLDocument;
use Dom\XMLDocument;
use DOMException;
use RuntimeException;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Component\String\Slugger\AsciiSlugger;
use Symfony\Component\String\Slugger\SluggerInterface;
use Symfony\Contracts\Cache\CacheInterface;
use Tests\Support\UnitTester;

final class HttpDataFetcherCest
{
    private CacheInterface $cache;
    private SluggerInterface $slugger;

    public function _before(): void
    {
        $this->cache = new ArrayAdapter();
        $this->slugger = new AsciiSlugger();
    }

    public function testCanInstantiate(UnitTester $I): void
    {
        $httpDataFetcher = $this->createFetcher();

        $I->assertInstanceOf(HttpDataFetcherInterface::class, $httpDataFetcher);
        $I->assertInstanceOf(HttpDataFetcher::class, $httpDataFetcher);
    }

    public function testGetJsonData(UnitTester $I): void
    {
        $httpDataFetcher = $this->createFetcher(
            MockResponse::fromFile(__DIR__.'/../TestSamples/JsonExample.json'),
        );

        $expected = ['foo' => ['bar', 'baz']];
        $data = $httpDataFetcher->getJsonData('https://api.rautemusik.fm/streams_onair/');

        $I->assertEquals($expected, $data);
    }

    public function testGetJsonDataExceptionOnError(UnitTester $I): void
    {
        $httpDataFetcher = $this->createFetcher(
            static fn () => throw new RuntimeException('test'),
        );

        $I->expectThrowable(
            RuntimeException::class,
            fn () => $httpDataFetcher->getJsonData('https://api.rautemusik.fm/streams_onair/')
        );
    }

    public function testGetXmlDom(UnitTester $I): void
    {
        $httpDataFetcher = $this->createFetcher(
            MockResponse::fromFile(__DIR__.'/../TestSamples/TechnoBaseSample.xml'),
        );

        $I->assertInstanceOf(
            XMLDocument::class,
            $httpDataFetcher->getXmlDom('https://tray.technobase.fm/radio.xml')
        );
    }

    public function testExceptionOnBrokenXml(UnitTester $I): void
    {
        $httpDataFetcher = $this->createFetcher(
            MockResponse::fromFile(__DIR__.'/../TestSamples/TechnoBaseSampleBroken.xml'),
        );

        $I->expectThrowable(
            DOMException::class,
            fn () => $httpDataFetcher->getXmlDom('https://tray.technobase.fm/radio.xml')
        );
    }

    public function testGetHtmlDom(UnitTester $I): void
    {
        $httpDataFetcher = $this->createFetcher(
            MockResponse::fromFile(__DIR__.'/../TestSamples/MetalOnlySampleNotOnAir.html'),
        );

        $I->assertInstanceOf(
            HTMLDocument::class,
            $httpDataFetcher->getHtmlDom('https://www.metal-only.de/sendeplan.html')
        );
    }

    public function testNoExceptionOnBrokenHtml(UnitTester $I): void
    {
        $httpDataFetcher = $this->createFetcher(
            MockResponse::fromFile(__DIR__.'/../TestSamples/Empty.html'),
        );

        $I->assertInstanceOf(
            HTMLDocument::class,
            $httpDataFetcher->getHtmlDom('https://www.metal-only.de/sendeplan.html')
        );
    }

    private function createFetcher(callable|MockResponse|null $response = null): HttpDataFetcher
    {
        return new HttpDataFetcher(
            new MockHttpClient($response),
            $this->cache,
            $this->slugger,
        );
    }
}
