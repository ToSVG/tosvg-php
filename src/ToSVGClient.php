<?php

declare(strict_types=1);

namespace ToSVG;

use Psr\Log\LoggerInterface;
use ToSVG\Data\RateLimitInfo;
use ToSVG\Http\HttpClient;
use ToSVG\Resources\BackgroundResource;
use ToSVG\Resources\ConvertResource;
use ToSVG\Resources\InfoResource;
use ToSVG\Resources\ResizeResource;

/**
 * ToSVG API Client.
 *
 * Main entry point for interacting with the ToSVG API.
 *
 * @example
 * ```php
 * $client = new ToSVGClient('tosvg_live_your_api_key');
 *
 * // Convert image to SVG
 * $result = $client->convert->imageToSvg('/path/to/image.png');
 * echo $result->svg;
 *
 * // Remove background
 * $result = $client->background->remove('/path/to/photo.jpg');
 * $result->downloadTo('/path/to/output.png');
 *
 * // Resize image
 * $result = $client->resize->resize('/path/to/image.png', new ResizeImageOptions(
 *     width: 800,
 *     height: 600,
 * ));
 * ```
 */
class ToSVGClient
{
    private HttpClient $httpClient;

    public readonly ConvertResource $convert;
    public readonly BackgroundResource $background;
    public readonly ResizeResource $resize;
    public readonly InfoResource $info;

    /**
     * Create a new ToSVG client.
     *
     * @param string $apiKey Your ToSVG API key (format: tosvg_{live|test}_...)
     * @param array{
     *     baseUri?: string,
     *     timeout?: int,
     *     maxRetries?: int,
     *     retryOnRateLimit?: bool,
     * } $config Optional configuration
     * @param LoggerInterface|null $logger PSR-3 logger for debug/warning output
     */
    public function __construct(
        string $apiKey,
        array $config = [],
        ?LoggerInterface $logger = null,
    ) {
        if (empty(trim($apiKey))) {
            throw new \InvalidArgumentException('API key cannot be empty');
        }

        $this->httpClient = new HttpClient(
            apiKey: $apiKey,
            baseUri: $config['baseUri'] ?? HttpClient::DEFAULT_BASE_URI,
            timeout: $config['timeout'] ?? HttpClient::DEFAULT_TIMEOUT,
            maxRetries: $config['maxRetries'] ?? HttpClient::DEFAULT_MAX_RETRIES,
            retryOnRateLimit: $config['retryOnRateLimit'] ?? true,
            logger: $logger,
        );

        $this->convert = new ConvertResource($this->httpClient);
        $this->background = new BackgroundResource($this->httpClient);
        $this->resize = new ResizeResource($this->httpClient);
        $this->info = new InfoResource($this->httpClient);
    }

    /**
     * Get the last known rate limit information.
     * Updated after each authenticated API call.
     */
    public function getRateLimitInfo(): ?RateLimitInfo
    {
        return $this->httpClient->getRateLimitInfo();
    }

    /**
     * Get the underlying HTTP client (for advanced use cases).
     */
    public function getHttpClient(): HttpClient
    {
        return $this->httpClient;
    }
}
