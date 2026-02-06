<?php

declare(strict_types=1);

namespace ToSVG\Tests;

use ToSVG\Data\RemoveBackgroundOptions;
use ToSVG\Data\RemoveBackgroundResult;
use ToSVG\Enums\Model;
use ToSVG\Enums\Provider;
use ToSVG\Resources\BackgroundResource;

class BackgroundResourceTest extends TestCase
{
    public function testRemoveBackgroundFileResponse(): void
    {
        $httpClient = $this->createMockHttpClient([
            $this->createSuccessResponse([
                'filename' => 'output_no_bg.png',
                'path' => 'https://tosvg.com/storage/results/output_no_bg.png',
                'file_size' => 5678,
                'processing_time' => 1.23,
                'provider' => 'rembg',
            ]),
        ]);

        $resource = new BackgroundResource($httpClient);
        $imagePath = $this->createTempImageFile('photo.jpg');

        $result = $resource->remove($imagePath);

        $this->assertInstanceOf(RemoveBackgroundResult::class, $result);
        $this->assertFalse($result->isBase64());
        $this->assertSame('output_no_bg.png', $result->filename);
        $this->assertSame('https://tosvg.com/storage/results/output_no_bg.png', $result->path);
        $this->assertSame(5678, $result->fileSize);
        $this->assertSame(1.23, $result->processingTime);
        $this->assertSame('rembg', $result->provider);
        $this->assertNull($result->image);
    }

    public function testRemoveBackgroundBase64Response(): void
    {
        $httpClient = $this->createMockHttpClient([
            $this->createSuccessResponse([
                'image' => 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJ...',
                'format' => 'png',
                'file_size' => 3456,
                'processing_time' => 0.98,
                'provider' => 'rembg',
            ]),
        ]);

        $resource = new BackgroundResource($httpClient);
        $imagePath = $this->createTempImageFile('photo.png');

        $result = $resource->remove($imagePath, new RemoveBackgroundOptions(
            returnBase64: true,
        ));

        $this->assertInstanceOf(RemoveBackgroundResult::class, $result);
        $this->assertTrue($result->isBase64());
        $this->assertNotNull($result->image);
        $this->assertSame('png', $result->format);
        $this->assertNull($result->filename);
        $this->assertNull($result->path);
    }

    public function testRemoveBackgroundWithCustomOptions(): void
    {
        $httpClient = $this->createMockHttpClient([
            $this->createSuccessResponse([
                'filename' => 'output.png',
                'path' => 'https://tosvg.com/storage/results/output.png',
                'file_size' => 2000,
                'processing_time' => 0.5,
                'provider' => 'rembg',
            ]),
        ]);

        $resource = new BackgroundResource($httpClient);
        $imagePath = $this->createTempImageFile();

        $result = $resource->remove($imagePath, new RemoveBackgroundOptions(
            provider: Provider::Rembg,
            model: Model::Silueta,
            format: 'jpg',
        ));

        $this->assertInstanceOf(RemoveBackgroundResult::class, $result);

        // Verify request params
        $request = $this->requestHistory[0]['request'];
        $body = (string) $request->getBody();
        $this->assertStringContainsString('silueta', $body);
    }

    public function testModelsEndpoint(): void
    {
        $httpClient = $this->createMockHttpClient([
            $this->createSuccessResponse([
                'providers' => ['rembg', 'withoutbg'],
                'models' => [
                    ['name' => 'u2net', 'provider' => 'rembg'],
                    ['name' => 'silueta', 'provider' => 'rembg'],
                ],
            ]),
        ]);

        $resource = new BackgroundResource($httpClient);
        $result = $resource->models();

        $this->assertIsArray($result);
        $this->assertArrayHasKey('providers', $result);
        $this->assertArrayHasKey('models', $result);
    }

    public function testModelsEndpointWithProvider(): void
    {
        $httpClient = $this->createMockHttpClient([
            $this->createSuccessResponse([
                'models' => [
                    ['name' => 'u2net', 'provider' => 'rembg'],
                ],
            ]),
        ]);

        $resource = new BackgroundResource($httpClient);
        $result = $resource->models(Provider::Rembg);

        $this->assertIsArray($result);

        // Verify query parameter was sent
        $request = $this->requestHistory[0]['request'];
        $this->assertStringContainsString('provider=rembg', $request->getUri()->getQuery());
    }

    public function testDownloadToWithBase64(): void
    {
        $base64Image = base64_encode('fake-png-content');

        $result = new RemoveBackgroundResult(
            filename: null,
            path: null,
            image: $base64Image,
            format: 'png',
            fileSize: 100,
            processingTime: 0.1,
            provider: 'rembg',
        );

        $destination = sys_get_temp_dir() . '/tosvg-test/downloaded.png';
        $result->downloadTo($destination);

        $this->assertFileExists($destination);
        $this->assertSame('fake-png-content', file_get_contents($destination));
    }
}
