<?php

declare(strict_types=1);

namespace ToSVG\Data;

/**
 * Result of image-to-SVG conversion.
 */
readonly class ImageToSvgResult
{
    public function __construct(
        public string $svg,
        public int $fileSize,
        public float $conversionTime,
    ) {
    }

    /**
     * Create from API response data.
     *
     * @param array<string, mixed> $data The 'data' portion of the API response
     */
    public static function fromResponse(array $data): self
    {
        return new self(
            svg: $data['svg'],
            fileSize: (int) $data['file_size'],
            conversionTime: (float) $data['conversion_time'],
        );
    }

    /**
     * Save the SVG content to a file.
     */
    public function saveTo(string $path): void
    {
        $dir = dirname($path);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        file_put_contents($path, $this->svg);
    }
}
