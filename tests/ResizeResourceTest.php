<?php

declare(strict_types=1);

namespace ToSVG\Tests;

use ToSVG\Data\ResizeImageOptions;
use ToSVG\Data\ResizeImageResult;
use ToSVG\Resources\ResizeResource;

class ResizeResourceTest extends TestCase
{
    public function testResizeSuccess(): void
    {
        $httpClient = $this->createMockHttpClient([
            $this->createSuccessResponse([
                'path' => 'https://tosvg.com/storage/results/resized.png',
                'size' => 8765,
                'dimensions' => ['width' => 800, 'height' => 600],
                'quality' => 90,
                'format' => 'png',
                'processing_time' => 0.34,
            ]),
        ]);

        $resource = new ResizeResource($httpClient);
        $imagePath = $this->createTempImageFile();

        $result = $resource->resize($imagePath, new ResizeImageOptions(
            width: 800,
            height: 600,
        ));

        $this->assertInstanceOf(ResizeImageResult::class, $result);
        $this->assertSame('https://tosvg.com/storage/results/resized.png', $result->path);
        $this->assertSame(8765, $result->size);
        $this->assertSame(800, $result->getWidth());
        $this->assertSame(600, $result->getHeight());
        $this->assertSame(90, $result->quality);
        $this->assertSame('png', $result->format);
        $this->assertSame(0.34, $result->processingTime);
    }

    public function testResizeWithAllOptions(): void
    {
        $httpClient = $this->createMockHttpClient([
            $this->createSuccessResponse([
                'path' => 'https://tosvg.com/storage/results/resized.webp',
                'size' => 4000,
                'dimensions' => ['width' => 1024, 'height' => 768],
                'quality' => 75,
                'format' => 'webp',
                'processing_time' => 0.2,
            ]),
        ]);

        $resource = new ResizeResource($httpClient);
        $imagePath = $this->createTempImageFile();

        $result = $resource->resize($imagePath, new ResizeImageOptions(
            width: 1024,
            height: 768,
            quality: 75,
            format: 'webp',
            maintainAspectRatio: false,
        ));

        $this->assertInstanceOf(ResizeImageResult::class, $result);
        $this->assertSame('webp', $result->format);
        $this->assertSame(75, $result->quality);

        // Verify request params
        $request = $this->requestHistory[0]['request'];
        $body = (string) $request->getBody();
        $this->assertStringContainsString('1024', $body);
        $this->assertStringContainsString('768', $body);
        $this->assertStringContainsString('webp', $body);
    }

    public function testResizeLimits(): void
    {
        $httpClient = $this->createMockHttpClient([
            $this->createSuccessResponse([
                'max_dimensions' => ['width' => 4096, 'height' => 4096],
                'min_dimensions' => ['width' => 1, 'height' => 1],
                'max_file_size' => 10240,
                'supported_formats' => ['png', 'jpg', 'jpeg', 'webp'],
                'quality_range' => ['min' => 1, 'max' => 100],
            ]),
        ]);

        $resource = new ResizeResource($httpClient);
        $result = $resource->limits();

        $this->assertIsArray($result);
        $this->assertArrayHasKey('max_dimensions', $result);
        $this->assertArrayHasKey('supported_formats', $result);
    }

    public function testResizeImageOptionsToApiParams(): void
    {
        $options = new ResizeImageOptions(
            width: 500,
            height: 300,
            quality: 85,
            format: 'jpg',
            maintainAspectRatio: true,
        );

        $params = $options->toApiParams();

        $this->assertSame(500, $params['width']);
        $this->assertSame(300, $params['height']);
        $this->assertSame(85, $params['quality']);
        $this->assertSame('jpg', $params['format']);
        $this->assertSame('true', $params['maintain_aspect_ratio']);
    }
}
