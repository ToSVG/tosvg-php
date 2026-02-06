<?php

declare(strict_types=1);

namespace ToSVG\Resources;

use ToSVG\Data\ResizeImageOptions;
use ToSVG\Data\ResizeImageResult;
use ToSVG\Http\HttpClient;

class ResizeResource
{
    public function __construct(
        private readonly HttpClient $httpClient,
    ) {
    }

    /**
     * Resize an image to specified dimensions.
     *
     * Accepts string (file path), SplFileInfo, or resource (use is_resource check).
     *
     * @param string|\SplFileInfo $image Image file input (also accepts resource)
     * @param ResizeImageOptions $options Resize options (width and height required)
     *
     * @throws \ToSVG\Exceptions\ToSVGException
     */
    public function resize(
        string|\SplFileInfo $image,
        ResizeImageOptions $options,
    ): ResizeImageResult {
        $multipart = [is_resource($image)
            ? $this->httpClient->prepareResource($image)
            : $this->httpClient->prepareFile($image)];

        foreach ($options->toApiParams() as $name => $value) {
            $multipart[] = [
                'name' => $name,
                'contents' => (string) $value,
            ];
        }

        $response = $this->httpClient->postMultipart('resize/image', $multipart);

        return ResizeImageResult::fromResponse($response['data'], $this->httpClient);
    }

    /**
     * Get resize limits and constraints.
     * Requires authentication.
     *
     * @return array<string, mixed> Max/min dimensions, file size, supported formats, quality range
     *
     * @throws \ToSVG\Exceptions\ToSVGException
     */
    public function limits(): array
    {
        $response = $this->httpClient->get('resize/limits', requiresAuth: true);

        return $response['data'] ?? $response;
    }
}
