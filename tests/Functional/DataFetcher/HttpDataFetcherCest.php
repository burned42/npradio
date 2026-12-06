<?php

declare(strict_types=1);

namespace Tests\Functional\DataFetcher;

use App\DataFetcher\HttpDataFetcher;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Component\String\Slugger\SluggerInterface;
use Symfony\Contracts\Cache\CacheInterface;
use Tests\Support\FunctionalTester;

final class HttpDataFetcherCest
{
    public function testJsonResponsesGetCached(FunctionalTester $I): void
    {
        $httpDataFetcher = $this->createFetcher($I, '["foobar"]', '["meep"]');

        $I->assertEquals(['foobar'], $httpDataFetcher->getJsonData('https://example.com/json'));
        $I->assertEquals(['foobar'], $httpDataFetcher->getJsonData('https://example.com/json'));
    }

    public function testXmlResponsesGetCached(FunctionalTester $I): void
    {
        $httpDataFetcher = $this->createFetcher(
            $I,
            '<root><item>foobar</item></root>',
            '<root><item>meep</item></root>',
        );

        $first = $httpDataFetcher->getXmlDom('https://example.com/xml');
        $second = $httpDataFetcher->getXmlDom('https://example.com/xml');

        $I->assertSame('foobar', $first->querySelector('item')?->textContent);
        $I->assertSame('foobar', $second->querySelector('item')?->textContent);
    }

    public function testHtmlResponsesGetCached(FunctionalTester $I): void
    {
        $httpDataFetcher = $this->createFetcher($I, '<p>foobar</p>', '<p>meep</p>');

        $first = $httpDataFetcher->getHtmlDom('https://example.com/html');
        $second = $httpDataFetcher->getHtmlDom('https://example.com/html');

        $I->assertSame('foobar', $first->querySelector('p')?->textContent);
        $I->assertSame('foobar', $second->querySelector('p')?->textContent);
    }

    private function createFetcher(FunctionalTester $I, string ...$responses): HttpDataFetcher
    {
        return new HttpDataFetcher(
            new MockHttpClient(array_map(
                static fn (string $body): MockResponse => new MockResponse($body),
                $responses,
            )),
            $I->grabService(CacheInterface::class),
            $I->grabService(SluggerInterface::class),
        );
    }
}
