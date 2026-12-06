<?php

declare(strict_types=1);

namespace App\Stream;

use DateTimeInterface;
use JsonSerializable;
use Override;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

#[Exclude]
final class StreamInfo implements JsonSerializable
{
    public ?string $track = null {
        set => self::normalizeString($value);
    }
    public ?string $artist = null {
        set => self::normalizeString($value);
    }
    public ?string $show = null {
        set => self::normalizeString($value);
    }
    public ?string $genre = null {
        set => self::normalizeString($value);
    }
    public ?string $moderator = null {
        set => self::normalizeString($value);
    }
    public ?DateTimeInterface $showStartTime = null;
    public ?DateTimeInterface $showEndTime = null;

    public function __construct(
        public readonly string $radioName,
        public readonly string $streamName,
        public readonly string $homepageUrl,
        public readonly string $streamUrl,
    ) {
    }

    /**
     * @return array<string, string|array<string|null>|null>
     */
    #[Override]
    public function jsonSerialize(): array
    {
        return [
            'radio_name' => $this->radioName,
            'stream_name' => $this->streamName,
            'homepage' => $this->homepageUrl,
            'stream_url' => $this->streamUrl,
            'show' => [
                'name' => $this->show,
                'genre' => $this->genre,
                'moderator' => $this->moderator,
                'start_time' => $this->showStartTime?->format('H:i'),
                'end_time' => $this->showEndTime?->format('H:i'),
            ],
            'track' => $this->track,
            'artist' => $this->artist,
        ];
    }

    private static function normalizeString(?string $value): ?string
    {
        if (null === $value) {
            return null;
        }

        $trimmed = trim($value);

        return '' === $trimmed ? null : $trimmed;
    }
}
