<?php

declare(strict_types=1);

namespace ToSVG\Tests;

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use ToSVG\Http\HttpClient;

/**
 * Base test case with Guzzle mock helpers.
 */
abstract class TestCase extends \PHPUnit\Framework\TestCase
{
    protected MockHandler $mockHandler;

    /** @var array<int, array<string, mixed>> */
    protected array $requestHistory = [];

    protected function createMockHttpClient(
        array $responses = [],
        string $apiKey = 'tosvg_test_mock_key_for_unit_testing',
        int $timeout = 30,
        int $maxRetries = 3,
        bool $retryOnRateLimit = true,
    ): HttpClient {
        $this->mockHandler = new MockHandler($responses);
        $this->requestHistory = [];

        $handlerStack = HandlerStack::create($this->mockHandler);
        $handlerStack->push(Middleware::history($this->requestHistory));

        $client = new Client(['handler' => $handlerStack]);

        return new HttpClient(
            apiKey: $apiKey,
            baseUri: 'https://tosvg.com/api/v1',
            timeout: $timeout,
            maxRetries: $maxRetries,
            retryOnRateLimit: $retryOnRateLimit,
            client: $client,
        );
    }

    protected function createJsonResponse(
        int $status = 200,
        array $body = [],
        array $headers = [],
    ): Response {
        return new Response(
            $status,
            array_merge(['Content-Type' => 'application/json'], $headers),
            json_encode($body),
        );
    }

    protected function createSuccessResponse(array $data, array $headers = []): Response
    {
        return $this->createJsonResponse(200, [
            'success' => true,
            'data' => $data,
        ], $headers);
    }

    /**
     * Create a temporary test image file.
     */
    protected function createTempImageFile(string $filename = 'test.png'): string
    {
        $tmpDir = sys_get_temp_dir() . '/tosvg-test';
        if (!is_dir($tmpDir)) {
            mkdir($tmpDir, 0755, true);
        }

        $path = $tmpDir . '/' . $filename;
        // Write minimal PNG header (1x1 pixel)
        file_put_contents($path, base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='
        ));

        return $path;
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        // Cleanup temp files
        $tmpDir = sys_get_temp_dir() . '/tosvg-test';
        if (is_dir($tmpDir)) {
            $files = glob($tmpDir . '/*');
            if ($files) {
                foreach ($files as $file) {
                    if (is_file($file)) {
                        unlink($file);
                    }
                }
            }
            @rmdir($tmpDir);
        }
    }
}
