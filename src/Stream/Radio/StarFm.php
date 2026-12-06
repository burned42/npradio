<?php

declare(strict_types=1);

namespace App\Stream\Radio;

use App\Stream\AbstractRadioStream;
use App\Stream\StreamInfo;
use Override;
use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;

#[AsTaggedItem(index: self::RADIO_NAME)]
final class StarFm extends AbstractRadioStream
{
    private const string RADIO_NAME = 'STAR FM';
    private const string HOMEPAGE_URL = 'https://nbg.starfm.de';

    private const string NUREMBERG = 'STAR FM Nürnberg';
    private const string FROM_HELL = 'STAR FM From Hell';
    /** @var string[] */
    private const array AVAILABLE_STREAMS = [
        self::FROM_HELL,
        self::NUREMBERG,
    ];
    /** @var string[] */
    private const array STREAM_URLS = [
        self::FROM_HELL => 'https://stream.starfm.de/fromhell/mp3-192/webseite',
        self::NUREMBERG => 'https://stream.starfm.de/nbg/mp3-192/webseite',
    ];
    private const string STREAM_INFO_BASE_URL = 'https://api.streamabc.net/metadata/channel/';
    /** @var string[] */
    private const array STREAM_INFO_URL_PATHS = [
        self::FROM_HELL => '30_lpuzm574hotr_d953.json',
        self::NUREMBERG => '30_nbw9xzg7b53v_rgfj.json',
    ];

    #[Override]
    public function getAvailableStreams(): array
    {
        return self::AVAILABLE_STREAMS;
    }

    #[Override]
    public static function getRadioName(): string
    {
        return self::RADIO_NAME;
    }

    #[Override]
    protected function getHomepageUrl(string $streamName): string
    {
        return self::HOMEPAGE_URL;
    }

    #[Override]
    protected function getStreamUrl(string $streamName): string
    {
        return self::STREAM_URLS[$streamName];
    }

    #[Override]
    protected function populateStreamInfo(StreamInfo $streamInfo): void
    {
        $url = self::STREAM_INFO_BASE_URL.self::STREAM_INFO_URL_PATHS[$streamInfo->streamName];
        $data = $this->getHttpDataFetcher()->getJsonData($url);

        $track = $data['song'] ?? null;
        if (is_string($track) && '' !== $track) {
            $streamInfo->track = $track;
        }
        $artist = $data['artist'] ?? null;
        if (is_string($artist) && '' !== $artist) {
            $streamInfo->artist = $artist;
        }
    }
}
