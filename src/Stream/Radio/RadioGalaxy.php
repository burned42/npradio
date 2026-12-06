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
    private const string STREAM_NAME = 'Radio Galaxy Mittelfranken';
    private const string HOMEPAGE_URL = 'https://mittelfranken.radiogalaxy.de/';
    private const string STREAM_URL = 'https://live.galaxy-mittelfranken.de/galaxy-mittelfranken.mp3';
    private const string INFO_URL = 'https://mittelfranken.radiogalaxy.de/cache/playlists/all-channels.json';

    #[Override]
    public function getAvailableStreams(): array
    {
        return [self::STREAM_NAME];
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
        return self::STREAM_URL;
    }

    #[Override]
    protected function populateStreamInfo(StreamInfo $streamInfo): void
    {
        $data = $this->httpDataFetcher->getJsonData(self::INFO_URL);

        if (!is_array($data[37] ?? null)) {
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

        if (!is_array($data['show'] ?? null)) {
            return;
        }

        if (is_string($data['show']['title'] ?? null)) {
            $streamInfo->show = $data['show']['title'];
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
