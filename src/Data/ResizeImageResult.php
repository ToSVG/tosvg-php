<?php

declare(strict_types=1);

namespace ToSVG\Data;

use ToSVG\Http\HttpClient;

/**
 * Result of image resize.
 */
readonly class ResizeImageResult
{
    public function __construct(
        public string $path,
        public int $size,
        public array $dimensions,
        public int $quality,
        public string $format,
        public float $processingTime,
        private ?HttpClient $httpClient = null,
    ) {
    }

    /**
     * Create from API response data.
     *
     * @param array<string, mixed> $data The 'data' portion of the API response
     */
    public static function fromResponse(array $data, ?HttpClient $httpClient = null): self
    {
        return new self(
            path: $data['path'],
            size: (int) $data['size'],
            dimensions: $data['dimensions'],
            quality: (int) $data['quality'],
            format: $data['format'],
            processingTime: (float) $data['processing_time'],
            httpClient: $httpClient,
        );
    }

    /**
     * Get the width of the resized image.
     */
    public function getWidth(): int
    {
        return (int) $this->dimensions['width'];
    }

    /**
     * Get the height of the resized image.
     */
    public function getHeight(): int
    {
        return (int) $this->dimensions['height'];
    }

    /**
     * Download the resized image to a local path.
     *
     * @throws \RuntimeException If download fails
     */
    public function downloadTo(string $destination): void
    {
        if ($this->httpClient === null) {
            throw new \RuntimeException('HTTP client not available for download');
        }

        $this->httpClient->downloadFile($this->path, $destination);
    }
}
