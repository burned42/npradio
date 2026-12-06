<?php

declare(strict_types=1);

namespace App\Stream;

use App\DataFetcher\HttpDataFetcherInterface;
use InvalidArgumentException;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Throwable;

use function Sentry\captureException;

#[AutoconfigureTag]
abstract class AbstractRadioStream
{
    final public function __construct(
        private readonly HttpDataFetcherInterface $httpDataFetcher,
    ) {
    }

    final protected function getHttpDataFetcher(): HttpDataFetcherInterface
    {
        return $this->httpDataFetcher;
    }

    final public function getStreamInfo(string $streamName): StreamInfo
    {
        $this->assertValidStreamName($streamName);

        $streamInfo = new StreamInfo(
            static::getRadioName(),
            $streamName,
            $this->getHomepageUrl($streamName),
            $this->getStreamUrl($streamName),
        );

        try {
            $this->populateStreamInfo($streamInfo);
        } catch (Throwable $t) {
            captureException($t);
        }

        return $streamInfo;
    }

    final protected function assertValidStreamName(string $streamName): void
    {
        if (!in_array($streamName, $this->getAvailableStreams(), true)) {
            throw new InvalidArgumentException('Invalid stream name given: '.$streamName);
        }
    }

    abstract public static function getRadioName(): string;

    /**
     * @return array<string>
     */
    abstract public function getAvailableStreams(): array;

    abstract protected function getHomepageUrl(string $streamName): string;

    abstract protected function getStreamUrl(string $streamName): string;

    abstract protected function populateStreamInfo(StreamInfo $streamInfo): void;
}
