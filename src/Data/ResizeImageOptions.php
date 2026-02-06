<?php

declare(strict_types=1);

namespace ToSVG\Data;

/**
 * Options for image resize.
 */
readonly class ResizeImageOptions
{
    public function __construct(
        public int $width,
        public int $height,
        public int $quality = 90,
        public string $format = 'png',
        public bool $maintainAspectRatio = true,
    ) {
    }

    /**
     * Convert to API parameters (snake_case).
     *
     * @return array<string, string|int>
     */
    public function toApiParams(): array
    {
        return [
            'width' => $this->width,
            'height' => $this->height,
            'quality' => $this->quality,
            'format' => $this->format,
            'maintain_aspect_ratio' => $this->maintainAspectRatio ? 'true' : 'false',
        ];
    }
}
