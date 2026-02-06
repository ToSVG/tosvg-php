<?php

declare(strict_types=1);

namespace ToSVG\Resources;

use ToSVG\Data\RemoveBackgroundOptions;
use ToSVG\Data\RemoveBackgroundResult;
use ToSVG\Enums\Provider;
use ToSVG\Http\HttpClient;

class BackgroundResource
{
    public function __construct(
        private readonly HttpClient $httpClient,
    ) {
    }

    /**
     * Remove background from an image using AI.
     *
     * Accepts string (file path), SplFileInfo, or resource (use is_resource check).
     *
     * @param string|\SplFileInfo $image Image file input (JPEG/PNG/JPG only, also accepts resource)
     * @param RemoveBackgroundOptions|null $options Background removal options
     *
     * @throws \ToSVG\Exceptions\ToSVGException
     */
    public function remove(
        string|\SplFileInfo $image,
        ?RemoveBackgroundOptions $options = null,
    ): RemoveBackgroundResult {
        $options ??= new RemoveBackgroundOptions();

        $multipart = [is_resource($image)
            ? $this->httpClient->prepareResource($image)
            : $this->httpClient->prepareFile($image)];

        foreach ($options->toApiParams() as $name => $value) {
            $multipart[] = [
                'name' => $name,
                'contents' => (string) $value,
            ];
        }

        $response = $this->httpClient->postMultipart('background/remove', $multipart);

        return RemoveBackgroundResult::fromResponse($response['data'], $this->httpClient);
    }

    /**
     * Get available background removal models.
     * Requires authentication.
     *
     * @param Provider|null $provider Filter by provider (optional)
     * @return array<string, mixed> Available models and providers
     *
     * @throws \ToSVG\Exceptions\ToSVGException
     */
    public function models(?Provider $provider = null): array
    {
        $query = [];
        if ($provider !== null) {
            $query['provider'] = $provider->value;
        }

        $response = $this->httpClient->get('background/models', $query, requiresAuth: true);

        return $response['data'] ?? $response;
    }
}
