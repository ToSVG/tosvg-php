<?php

declare(strict_types=1);

namespace ToSVG\Resources;

use ToSVG\Data\ImageToSvgOptions;
use ToSVG\Data\ImageToSvgResult;
use ToSVG\Http\HttpClient;

class ConvertResource
{
    public function __construct(
        private readonly HttpClient $httpClient,
    ) {
    }

    /**
     * Convert a raster image to SVG.
     *
     * Accepts string (file path), SplFileInfo, or resource (use is_resource check).
     * For resource/stream inputs, the method will use prepareResource internally.
     *
     * @param string|\SplFileInfo $image Image file input (also accepts resource via mixed)
     * @param ImageToSvgOptions|null $options Conversion options (null for defaults)
     *
     * @throws \ToSVG\Exceptions\ToSVGException
     */
    public function imageToSvg(
        string|\SplFileInfo $image,
        ?ImageToSvgOptions $options = null,
    ): ImageToSvgResult {
        $options ??= new ImageToSvgOptions();

        $multipart = [is_resource($image)
            ? $this->httpClient->prepareResource($image)
            : $this->httpClient->prepareFile($image)];

        foreach ($options->toApiParams() as $name => $value) {
            $multipart[] = [
                'name' => $name,
                'contents' => (string) $value,
            ];
        }

        $response = $this->httpClient->postMultipart('convert/image-to-svg', $multipart);

        return ImageToSvgResult::fromResponse($response['data']);
    }

    /**
     * Get supported conversion formats.
     * Requires authentication.
     *
     * @return array<string, mixed> Supported formats with max_size, max_dimensions
     *
     * @throws \ToSVG\Exceptions\ToSVGException
     */
    public function supportedFormats(): array
    {
        $response = $this->httpClient->get('convert/supported-formats', requiresAuth: true);

        return $response['data'] ?? $response;
    }
}
