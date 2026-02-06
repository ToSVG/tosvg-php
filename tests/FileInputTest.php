<?php

declare(strict_types=1);

namespace ToSVG\Tests;

use ToSVG\Http\HttpClient;

class FileInputTest extends TestCase
{
    public function testPrepareFileFromPath(): void
    {
        $httpClient = $this->createMockHttpClient();
        $imagePath = $this->createTempImageFile('test-image.png');

        $result = $httpClient->prepareFile($imagePath);

        $this->assertSame('image', $result['name']);
        $this->assertSame('test-image.png', $result['filename']);
        $this->assertIsResource($result['contents']);
    }

    public function testPrepareFileFromResource(): void
    {
        $httpClient = $this->createMockHttpClient();
        $imagePath = $this->createTempImageFile('stream-test.png');
        $stream = fopen($imagePath, 'r');

        $result = $httpClient->prepareResource($stream);

        $this->assertSame('image', $result['name']);
        $this->assertSame('stream-test.png', $result['filename']);

        if (is_resource($stream)) {
            fclose($stream);
        }
    }

    public function testPrepareFileFromSplFileInfo(): void
    {
        $httpClient = $this->createMockHttpClient();
        $imagePath = $this->createTempImageFile('spl-test.png');
        $fileInfo = new \SplFileInfo($imagePath);

        $result = $httpClient->prepareFile($fileInfo);

        $this->assertSame('image', $result['name']);
        $this->assertSame('spl-test.png', $result['filename']);
        $this->assertIsResource($result['contents']);
    }

    public function testPrepareFileWithCustomFieldName(): void
    {
        $httpClient = $this->createMockHttpClient();
        $imagePath = $this->createTempImageFile();

        $result = $httpClient->prepareFile($imagePath, 'file');

        $this->assertSame('file', $result['name']);
    }

    public function testPrepareFilePathNotFound(): void
    {
        $httpClient = $this->createMockHttpClient();

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('File not found');

        $httpClient->prepareFile('/nonexistent/path/image.png');
    }

    public function testPrepareFileSplFileInfoNotFound(): void
    {
        $httpClient = $this->createMockHttpClient();
        $fileInfo = new \SplFileInfo('/nonexistent/path/image.png');

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('File not found');

        $httpClient->prepareFile($fileInfo);
    }

    public function testMultipartRequestContainsFile(): void
    {
        $httpClient = $this->createMockHttpClient([
            $this->createSuccessResponse([
                'svg' => '<svg></svg>',
                'file_size' => 50,
                'conversion_time' => 0.1,
            ]),
        ]);

        $imagePath = $this->createTempImageFile('multipart-test.png');
        $file = $httpClient->prepareFile($imagePath);

        $multipart = [
            $file,
            ['name' => 'options[color_mode]', 'contents' => 'color'],
        ];

        $result = $httpClient->postMultipart('convert/image-to-svg', $multipart);

        $this->assertTrue($result['success']);

        // Verify the request had multipart content type
        $request = $this->requestHistory[0]['request'];
        $contentType = $request->getHeaderLine('Content-Type');
        $this->assertStringContainsString('multipart/form-data', $contentType);
    }

    public function testResourceStreamFilenameDefault(): void
    {
        $httpClient = $this->createMockHttpClient();

        // Create a temp stream without a meaningful URI
        $stream = fopen('php://memory', 'r+');
        fwrite($stream, 'fake image data');
        rewind($stream);

        $result = $httpClient->prepareResource($stream);

        // For php://memory, basename would be "memory" or similar
        $this->assertSame('image', $result['name']);
        $this->assertNotEmpty($result['filename']);

        fclose($stream);
    }

    public function testAuthHeaderPresentOnAuthenticatedRequest(): void
    {
        $httpClient = $this->createMockHttpClient([
            $this->createSuccessResponse(['formats' => []]),
        ], apiKey: 'tosvg_live_test_key_12345678901234567');

        $httpClient->get('convert/supported-formats', requiresAuth: true);

        $request = $this->requestHistory[0]['request'];
        $this->assertTrue($request->hasHeader('X-API-Key'));
        $this->assertSame('tosvg_live_test_key_12345678901234567', $request->getHeaderLine('X-API-Key'));
    }

    public function testNoAuthHeaderOnUnauthenticatedRequest(): void
    {
        $httpClient = $this->createMockHttpClient([
            $this->createJsonResponse(200, [
                'success' => true,
                'status' => 'healthy',
                'timestamp' => '2026-02-07T12:00:00Z',
                'services' => [],
            ]),
        ]);

        $httpClient->get('health', requiresAuth: false);

        $request = $this->requestHistory[0]['request'];
        $this->assertFalse($request->hasHeader('X-API-Key'));
    }
}
