<?php

declare(strict_types=1);

namespace ToSVG\Data;

use ToSVG\Enums\ColorMode;
use ToSVG\Enums\Mode;

/**
 * Options for image-to-SVG conversion.
 */
readonly class ImageToSvgOptions
{
    public function __construct(
        public ColorMode $colorMode = ColorMode::Color,
        public Mode $mode = Mode::Polygon,
        public int $filterSpeckle = 8,
        public int $cornerThreshold = 30,
        public int $colorPrecision = 4,
    ) {
    }

    /**
     * Convert to API parameters (snake_case with options[] prefix).
     *
     * @return array<string, string|int>
     */
    public function toApiParams(): array
    {
        return [
            'options[color_mode]' => $this->colorMode->value,
            'options[mode]' => $this->mode->value,
            'options[filter_speckle]' => $this->filterSpeckle,
            'options[corner_threshold]' => $this->cornerThreshold,
            'options[color_precision]' => $this->colorPrecision,
        ];
    }
}
