<?php

declare(strict_types=1);

namespace App\Stream\Radio;

use App\Stream\AbstractRadioStream;
use App\Stream\StreamInfo;
use Override;
use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;

#[AsTaggedItem(index: self::RADIO_NAME)]
final class RadioGalaxy extends AbstractRadioStream
{
    private const string RADIO_NAME = 'Radio Galaxy';

    private const string MITTELFRANKEN = 'Radio Galaxy Mittelfranken';
    /** @var string[] */
    private const array AVAILABLE_STREAMS = [
        self::MITTELFRANKEN,
    ];
    /** @var string[] */
    private const array HOMEPAGE_URLS = [
        self::MITTELFRANKEN => 'https://mittelfranken.radiogalaxy.de/',
    ];
    /** @var string[] */
    private const array STREAM_URLS = [
        self::MITTELFRANKEN => 'https://live.galaxy-mittelfranken.de/galaxy-mittelfranken.mp3',
    ];
    /** @var string[] */
    private const array INFO_URLS_BY_STREAM = [
        self::MITTELFRANKEN => 'https://mittelfranken.radiogalaxy.de/cache/playlists/all-channels.json',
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
        return self::HOMEPAGE_URLS[$streamName];
    }

    #[Override]
    protected function getStreamUrl(string $streamName): string
    {
        return self::STREAM_URLS[$streamName];
    }

    #[Override]
    protected function populateStreamInfo(StreamInfo $streamInfo): void
    {
        $url = self::INFO_URLS_BY_STREAM[$streamInfo->streamName];
        $data = $this->getHttpDataFetcher()->getJsonData($url);

        if (!is_array($data[37])) {
            return;
        }

        $data = $data[37];

        if (is_array($data['playlist'] ?? null)) {
            $current = array_first($data['playlist']);
            if (
                is_array($current)
                && is_string($current['interpret'] ?? null)
                && is_string($current['title'] ?? null)
            ) {
                $streamInfo->artist = $current['interpret'];
                $streamInfo->track = $current['title'];
            }
        }

        if (!is_array($data['show'])) {
            return;
        }

        if (is_string($data['show']['title'] ?? null)) {
            $streamInfo->show = trim($data['show']['title']);
        }

        if (is_string($data['show']['host'] ?? null)) {
            $streamInfo->moderator = preg_replace(
                '/^mit /',
                '',
                trim($data['show']['host'])
            );
        }
    }
}
