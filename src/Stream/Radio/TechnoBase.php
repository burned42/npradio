<?php

declare(strict_types=1);

namespace App\Stream\Radio;

use App\Stream\AbstractRadioStream;
use App\Stream\StreamInfo;
use DateTimeImmutable;
use DateTimeInterface;
use Dom\Element;
use Override;
use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;

#[AsTaggedItem(index: self::RADIO_NAME)]
final class TechnoBase extends AbstractRadioStream
{
    private const string RADIO_NAME = 'TechnoBase.FM';
    private const string URL = 'https://tray.technobase.fm/radio.xml';

    private const string TECHNOBASE = 'TechnoBase.FM';
    private const string HOUSETIME = 'HouseTime.FM';
    private const string HARDBASE = 'HardBase.FM';
    private const string TRANCEBASE = 'TranceBase.FM';
    /**
     * Values are the filenames for the stream urls.
     *
     * @var string[]
     */
    private const array AVAILABLE_STREAMS = [
        self::TECHNOBASE => 'tb',
        self::HOUSETIME => 'ht',
        self::HARDBASE => 'hb',
        self::TRANCEBASE => 'trb',
    ];

    private function getStreamNameWithoutSuffix(string $streamName): string
    {
        return substr($streamName, 0, -3);
    }

    #[Override]
    protected function getHomepageUrl(string $streamName): string
    {
        return 'https://www.'.strtolower($streamName);
    }

    #[Override]
    protected function getStreamUrl(string $streamName): string
    {
        $fileName = self::AVAILABLE_STREAMS[$streamName];

        return 'https://mp3.stream.tb-group.fm/'.$fileName.'.mp3';
    }

    #[Override]
    public function getAvailableStreams(): array
    {
        return array_keys(self::AVAILABLE_STREAMS);
    }

    #[Override]
    public static function getRadioName(): string
    {
        return self::RADIO_NAME;
    }

    #[Override]
    protected function populateStreamInfo(StreamInfo $streamInfo): void
    {
        $dom = $this->getHttpDataFetcher()->getXmlDom(self::URL);

        $streamInfoNode = null;

        $radioNodes = $dom->querySelectorAll('weareone > radio');
        foreach ($radioNodes as $radioNode) {
            $name = $radioNode->querySelector('name')?->textContent;
            if ($this->getStreamNameWithoutSuffix($streamInfo->streamName) === $name) {
                $streamInfoNode = $radioNode;
                break;
            }
        }

        if (!$streamInfoNode instanceof Element) {
            return;
        }

        $streamInfo->moderator = $streamInfoNode->querySelector('moderator')?->textContent;
        $streamInfo->show = $streamInfoNode->querySelector('show')?->textContent;
        $streamInfo->genre = $streamInfoNode->querySelector('style')?->textContent;
        $streamInfo->artist = $streamInfoNode->querySelector('artist')?->textContent;
        $streamInfo->track = $streamInfoNode->querySelector('song')?->textContent;

        $startTime = $this->getTimeContent($streamInfoNode, 'starttime');
        $endTime = $this->getTimeContent($streamInfoNode, 'endtime');
        if (
            $startTime instanceof DateTimeInterface
            && $endTime instanceof DateTimeInterface
            && $startTime->format('H:i') !== $endTime->format('H:i')
        ) {
            $streamInfo->showStartTime = $startTime;
            $streamInfo->showEndTime = $endTime;
        }
    }

    private function getTimeContent(Element $node, string $name): ?DateTimeInterface
    {
        $time = $node->querySelector($name)?->textContent;
        if (null === $time) {
            return null;
        }

        $time = trim($time);
        if ('' === $time) {
            return null;
        }

        return new DateTimeImmutable(
            str_pad($time, 2, '0', STR_PAD_LEFT).':00'
        );
    }
}
