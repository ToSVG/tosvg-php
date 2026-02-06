<?php

declare(strict_types=1);

namespace ToSVG\Http;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\Psr7\Utils;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use ToSVG\Data\RateLimitInfo;
use ToSVG\Exceptions\NetworkException;
use ToSVG\Exceptions\RateLimitException;
use ToSVG\Exceptions\ToSVGException;

class HttpClient
{
    private Client $client;
    private LoggerInterface $logger;
    private ?RateLimitInfo $rateLimitInfo = null;

    public const DEFAULT_BASE_URI = 'https://tosvg.com/api/v1';
    public const DEFAULT_TIMEOUT = 30;
    public const DEFAULT_MAX_RETRIES = 3;
    public const DEFAULT_RETRY_FALLBACK_SECONDS = 60;

    public function __construct(
        private readonly string $apiKey,
        private readonly string $baseUri = self::DEFAULT_BASE_URI,
        private readonly int $timeout = self::DEFAULT_TIMEOUT,
        private readonly int $maxRetries = self::DEFAULT_MAX_RETRIES,
        private readonly bool $retryOnRateLimit = true,
        ?LoggerInterface $logger = null,
        ?Client $client = null,
    ) {
        $this->logger = $logger ?? new NullLogger();
        $this->client = $client ?? new Client([
            'base_uri' => rtrim($this->baseUri, '/') . '/',
            'timeout' => $this->timeout,
            'http_errors' => false,
        ]);
    }

    /**
     * Send a GET request.
     *
     * @param array<string, mixed> $query Query parameters
     * @return array<string, mixed> Decoded response
     *
     * @throws ToSVGException
     */
    public function get(string $uri, array $query = [], bool $requiresAuth = true): array
    {
        $options = [];

        if (!empty($query)) {
            $options['query'] = $query;
        }

        if ($requiresAuth) {
            $options['headers'] = $this->getAuthHeaders();
        }

        return $this->sendRequest('GET', $uri, $options);
    }

    /**
     * Send a multipart POST request (for file uploads).
     *
     * @param array<int, array<string, mixed>> $multipart Multipart form data
     * @return array<string, mixed> Decoded response
     *
     * @throws ToSVGException
     */
    public function postMultipart(string $uri, array $multipart): array
    {
        $options = [
            'multipart' => $multipart,
            'headers' => $this->getAuthHeaders(),
        ];

        return $this->sendRequest('POST', $uri, $options);
    }

    /**
     * Download a file from the given URL to a local destination.
     *
     * @throws \RuntimeException If download fails
     */
    public function downloadFile(string $url, string $destination): void
    {
        $dir = dirname($destination);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        try {
            $response = $this->client->get($url, [
                'headers' => $this->getAuthHeaders(),
                'sink' => $destination,
            ]);

            if ($response->getStatusCode() >= 400) {
                throw new \RuntimeException(
                    "Failed to download file: HTTP {$response->getStatusCode()}"
                );
            }
        } catch (ConnectException $e) {
            throw new \RuntimeException("Network error downloading file: {$e->getMessage()}", 0, $e);
        }
    }

    /**
     * Get the last known rate limit info.
     */
    public function getRateLimitInfo(): ?RateLimitInfo
    {
        return $this->rateLimitInfo;
    }

    /**
     * Prepare a file input for multipart upload.
     *
     * Supports:
     * - string: treated as file path
     * - resource: used as stream
     * - SplFileInfo: file path extracted from object
     *
     * @return array{name: string, contents: mixed, filename: string}
     *
     * @throws \InvalidArgumentException If file type is unsupported or file not found
     */
    public function prepareFile(string|\SplFileInfo $file, string $fieldName = 'image'): array
    {
        if (is_string($file)) {
            // File path
            if (!file_exists($file)) {
                throw new \InvalidArgumentException("File not found: {$file}");
            }

            return [
                'name' => $fieldName,
                'contents' => Utils::tryFopen($file, 'r'),
                'filename' => basename($file),
            ];
        }

        if ($file instanceof \SplFileInfo) {
            $path = $file->getRealPath();

            if ($path === false || !file_exists($path)) {
                throw new \InvalidArgumentException("File not found: {$file->getPathname()}");
            }

            return [
                'name' => $fieldName,
                'contents' => Utils::tryFopen($path, 'r'),
                'filename' => $file->getFilename(),
            ];
        }

        throw new \InvalidArgumentException('Unsupported file input type');
    }

    /**
     * Prepare a resource/stream for multipart upload.
     *
     * @param resource $resource A stream resource
     * @return array{name: string, contents: mixed, filename: string}
     */
    public function prepareResource(mixed $resource, string $fieldName = 'image'): array
    {
        if (!is_resource($resource)) {
            throw new \InvalidArgumentException('Expected a valid stream resource');
        }

        $meta = stream_get_meta_data($resource);
        $filename = isset($meta['uri']) ? basename($meta['uri']) : 'image';

        return [
            'name' => $fieldName,
            'contents' => $resource,
            'filename' => $filename,
        ];
    }

    /**
     * Send an HTTP request with retry logic for rate limiting.
     *
     * @return array<string, mixed> Decoded response body
     *
     * @throws ToSVGException
     */
    private function sendRequest(string $method, string $uri, array $options): array
    {
        $attempt = 0;
        $maxAttempts = $this->retryOnRateLimit ? ($this->maxRetries + 1) : 1;

        while ($attempt < $maxAttempts) {
            $attempt++;

            try {
                $this->logger->debug('ToSVG API request', [
                    'method' => $method,
                    'uri' => $uri,
                    'attempt' => $attempt,
                ]);

                $response = $this->client->request($method, ltrim($uri, '/'), $options);
            } catch (ConnectException $e) {
                $this->logger->error('ToSVG API network error', [
                    'uri' => $uri,
                    'error' => $e->getMessage(),
                ]);

                throw new NetworkException(
                    message: "Connection failed: {$e->getMessage()}",
                    previous: $e,
                );
            } catch (RequestException $e) {
                if ($e->hasResponse()) {
                    $response = $e->getResponse();
                } else {
                    throw new NetworkException(
                        message: "Request failed: {$e->getMessage()}",
                        previous: $e,
                    );
                }
            }

            $statusCode = $response->getStatusCode();
            $rawBody = (string) $response->getBody();
            $headers = $response->getHeaders();

            // Parse rate limit headers from every response
            $rateLimitInfo = RateLimitInfo::fromHeaders($headers);
            if ($rateLimitInfo !== null) {
                $this->rateLimitInfo = $rateLimitInfo;
            }

            // Success response
            if ($statusCode >= 200 && $statusCode < 300) {
                $decoded = json_decode($rawBody, true);

                if ($decoded === null && $rawBody !== '') {
                    $this->logger->warning('ToSVG API returned non-JSON success response', [
                        'status' => $statusCode,
                    ]);

                    return ['raw' => $rawBody];
                }

                return $decoded ?? [];
            }

            // Try to decode error body as JSON
            $body = json_decode($rawBody, true);

            // Handle 429 with retry logic
            if ($statusCode === 429 && $this->retryOnRateLimit && $attempt < $maxAttempts) {
                $retryAfter = $this->determineRetryAfter($body, $headers);

                $this->logger->warning('ToSVG API rate limited, retrying', [
                    'attempt' => $attempt,
                    'retryAfter' => $retryAfter,
                ]);

                sleep($retryAfter);
                continue;
            }

            // For 502/503/504 — response body may not be valid JSON
            if ($statusCode >= 502 && $statusCode <= 504 && $body === null) {
                $this->logger->error('ToSVG API gateway error (non-JSON response)', [
                    'status' => $statusCode,
                ]);
            }

            // Throw appropriate exception
            throw ToSVGException::fromResponse($statusCode, $body, $rawBody);
        }

        // Should not reach here, but safety net
        throw new RateLimitException(
            message: 'Rate limit exceeded after maximum retries',
            retryAfter: self::DEFAULT_RETRY_FALLBACK_SECONDS,
        );
    }

    /**
     * Determine retry wait time from response.
     * Priority: body retry_after → Retry-After header → fallback 60s
     */
    private function determineRetryAfter(?array $body, array $headers): int
    {
        // 1. Check body for retry_after
        if (isset($body['retry_after']) && is_numeric($body['retry_after'])) {
            return (int) $body['retry_after'];
        }

        // 2. Check Retry-After header
        $headerValue = $headers['Retry-After'][0] ?? $headers['retry-after'][0] ?? null;
        if ($headerValue !== null && is_numeric($headerValue)) {
            return (int) $headerValue;
        }

        // 3. Fallback
        return self::DEFAULT_RETRY_FALLBACK_SECONDS;
    }

    /**
     * Get authentication headers.
     *
     * @return array<string, string>
     */
    private function getAuthHeaders(): array
    {
        return [
            'X-API-Key' => $this->apiKey,
            'Accept' => 'application/json',
        ];
    }
}
