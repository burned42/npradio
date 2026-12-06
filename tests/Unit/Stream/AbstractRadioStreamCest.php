<?php

declare(strict_types=1);

namespace Tests\Unit\Stream;

use App\DataFetcher\HttpDataFetcherInterface;
use App\Stream\AbstractRadioStream;
use App\Stream\StreamInfo;
use Codeception\Stub;
use InvalidArgumentException;
use RuntimeException;
use Tests\Support\UnitTester;

final class AbstractRadioStreamCest
{
    public function testConstructor(UnitTester $I): void
    {
        $radioStream = $this->createRadioStream();

        $I->assertInstanceOf(AbstractRadioStream::class, $radioStream);
    }

    public function testGetStreamInfoPopulatesBaseAndStreamInfo(UnitTester $I): void
    {
        $radioStream = $this->createRadioStream();

        $info = $radioStream->getStreamInfo('bar');

        $I->assertSame('foo', $info->radioName);
        $I->assertSame('bar', $info->streamName);
        $I->assertSame('https://example.com', $info->homepageUrl);
        $I->assertSame('https://example.com/stream', $info->streamUrl);
        $I->assertSame('test-track', $info->track);
    }

    public function testGetStreamInfoThrowsOnInvalidStreamName(UnitTester $I): void
    {
        $radioStream = $this->createRadioStream();

        $I->expectThrowable(
            new InvalidArgumentException('Invalid stream name given: baz'),
            static fn () => $radioStream->getStreamInfo('baz'),
        );
    }

    public function testGetStreamInfoReturnsBaseInfoOnException(UnitTester $I): void
    {
        $radioStream = $this->createRadioStream(throwOnPopulate: true);

        $info = $radioStream->getStreamInfo('bar');

        $I->assertSame('bar', $info->streamName);
        $I->assertNull($info->track);
    }

    private function createRadioStream(bool $throwOnPopulate = false): AbstractRadioStream
    {
        $httpDataFetcher = Stub::makeEmpty(HttpDataFetcherInterface::class);

        $radioStream = new class($httpDataFetcher) extends AbstractRadioStream {
            public bool $throwOnPopulate = false;

            public static function getRadioName(): string
            {
                return 'foo';
            }

            public function getAvailableStreams(): array
            {
                return ['bar'];
            }

            protected function getHomepageUrl(string $streamName): string
            {
                return 'https://example.com';
            }

            protected function getStreamUrl(string $streamName): string
            {
                return 'https://example.com/stream';
            }

            protected function populateStreamInfo(StreamInfo $streamInfo): void
            {
                if ($this->throwOnPopulate) {
                    throw new RuntimeException('test');
                }

                $streamInfo->track = 'test-track';
            }
        };
        $radioStream->throwOnPopulate = $throwOnPopulate;

        return $radioStream;
    }
}
