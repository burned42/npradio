<?php

declare(strict_types=1);

namespace App\Controller;

use App\Stream\AbstractRadioStream;
use App\Stream\StreamInfo;
use InvalidArgumentException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\AutowireLocator;
use Symfony\Component\HttpKernel\Attribute\Cache;
use Symfony\Component\HttpKernel\Attribute\Serialize;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Service\ServiceProviderInterface;

use function Sentry\captureException;

final class ApiController extends AbstractController
{
    /**
     * @param ServiceProviderInterface<AbstractRadioStream> $radios
     */
    public function __construct(
        #[AutowireLocator(AbstractRadioStream::class)]
        private readonly ServiceProviderInterface $radios,
    ) {
    }

    /**
     * @return string[]
     */
    #[Route('/api/radios', methods: ['GET'], format: 'json')]
    #[Cache(smaxage: 300, mustRevalidate: true)]
    #[Serialize]
    public function getRadioNames(): array
    {
        return array_keys($this->radios->getProvidedServices());
    }

    /**
     * @return string[]
     */
    #[Route('/api/radios/{radioName}/streams', methods: ['GET'], format: 'json')]
    #[Cache(smaxage: 300, mustRevalidate: true)]
    #[Serialize]
    public function getStreams(string $radioName): array
    {
        try {
            $radioClass = $this->getRadioClass($radioName);
        } catch (InvalidArgumentException $e) {
            captureException($e);

            throw $this->createNotFoundException($e->getMessage());
        }

        return $radioClass->getAvailableStreams();
    }

    #[Route('/api/radios/{radioName}/streams/{streamName}', methods: ['GET'], format: 'json')]
    #[Cache(smaxage: 30, mustRevalidate: true)]
    #[Serialize]
    public function getStreamInfo(string $radioName, string $streamName): StreamInfo
    {
        try {
            return $this->getRadioClass($radioName)
                ->getStreamInfo($streamName);
        } catch (InvalidArgumentException $e) {
            captureException($e);

            throw $this->createNotFoundException($e->getMessage());
        }
    }

    private function getRadioClass(string $radioName): AbstractRadioStream
    {
        if (!$this->radios->has($radioName)) {
            throw new InvalidArgumentException('Invalid radio name given: '.$radioName);
        }

        return $this->radios->get($radioName);
    }
}
