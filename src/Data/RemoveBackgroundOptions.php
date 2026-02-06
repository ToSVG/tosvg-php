<?php

declare(strict_types=1);

namespace ToSVG\Data;

use ToSVG\Enums\Model;
use ToSVG\Enums\Provider;

/**
 * Options for background removal.
 */
readonly class RemoveBackgroundOptions
{
    public function __construct(
        public Provider $provider = Provider::Rembg,
        public ?Model $model = null,
        public string $format = 'png',
        public bool $returnBase64 = false,
    ) {
    }

    /**
     * Convert to API parameters (snake_case).
     *
     * @return array<string, string|bool>
     */
    public function toApiParams(): array
    {
        $params = [
            'provider' => $this->provider->value,
            'format' => $this->format,
            'return_base64' => $this->returnBase64 ? 'true' : 'false',
        ];

        if ($this->model !== null) {
            $params['model'] = $this->model->value;
        }

        return $params;
    }
}
