<?php

declare(strict_types=1);

namespace ToSVG\Data;

use ToSVG\Http\HttpClient;

/**
 * Result of background removal.
 *
 * Has two shapes depending on return_base64:
 * - File response:   filename + path (image/format are null)
 * - Base64 response: image + format  (filename/path are null)
 */
readonly class RemoveBackgroundResult
{
    public function __construct(
        public ?string $filename,
        public ?string $path,
        public ?string $image,
        public ?string $format,
        public int $fileSize,
        public float $processingTime,
        public string $provider,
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
            filename: $data['filename'] ?? null,
            path: $data['path'] ?? null,
            image: $data['image'] ?? null,
            format: $data['format'] ?? null,
            fileSize: (int) $data['file_size'],
            processingTime: (float) $data['processing_time'],
            provider: $data['provider'],
            httpClient: $httpClient,
        );
    }

    /**
     * Whether this result contains a base64-encoded image.
     */
    public function isBase64(): bool
    {
        return $this->image !== null;
    }

    /**
     * Download the result file to a local path.
     * Only available when return_base64 was false (file response with path).
     *
     * @throws \RuntimeException If no download path is available or download fails
     */
    public function downloadTo(string $destination): void
    {
        if ($this->isBase64()) {
            // For base64 responses, decode and save directly
            $dir = dirname($destination);
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }

            $decoded = base64_decode($this->image, true);
            if ($decoded === false) {
                throw new \RuntimeException('Failed to decode base64 image data');
            }

            file_put_contents($destination, $decoded);
            return;
        }

        if ($this->path === null) {
            throw new \RuntimeException('No download path available in result');
        }

        if ($this->httpClient === null) {
            throw new \RuntimeException('HTTP client not available for download');
        }

        $this->httpClient->downloadFile($this->path, $destination);
    }
}
