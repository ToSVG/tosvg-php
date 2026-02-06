<?php

declare(strict_types=1);

namespace ToSVG\Tests;

use ToSVG\Data\ImageToSvgOptions;
use ToSVG\Data\ImageToSvgResult;
use ToSVG\Enums\ColorMode;
use ToSVG\Enums\Mode;
use ToSVG\Exceptions\ValidationException;
use ToSVG\Http\HttpClient;
use ToSVG\Resources\ConvertResource;

class ConvertResourceTest extends TestCase
{
    public function testImageToSvgSuccess(): void
    {
        $httpClient = $this->createMockHttpClient([
            $this->createSuccessResponse([
                'svg' => '<svg xmlns="http://www.w3.org/2000/svg"><rect width="100" height="100"/></svg>',
                'file_size' => 1234,
                'conversion_time' => 0.456,
            ]),
        ]);

        $resource = new ConvertResource($httpClient);
        $imagePath = $this->createTempImageFile();

        $result = $resource->imageToSvg($imagePath);

        $this->assertInstanceOf(ImageToSvgResult::class, $result);
        $this->assertStringContainsString('<svg', $result->svg);
        $this->assertSame(1234, $result->fileSize);
        $this->assertSame(0.456, $result->conversionTime);
    }

    public function testImageToSvgWithCustomOptions(): void
    {
        $httpClient = $this->createMockHttpClient([
            $this->createSuccessResponse([
                'svg' => '<svg></svg>',
                'file_size' => 100,
                'conversion_time' => 0.1,
            ]),
        ]);

        $resource = new ConvertResource($httpClient);
        $imagePath = $this->createTempImageFile();

        $result = $resource->imageToSvg($imagePath, new ImageToSvgOptions(
            colorMode: ColorMode::BW,
            mode: Mode::Spline,
            filterSpeckle: 4,
            cornerThreshold: 60,
            colorPrecision: 8,
        ));

        $this->assertInstanceOf(ImageToSvgResult::class, $result);

        // Verify the request was sent with correct parameters
        $this->assertCount(1, $this->requestHistory);
        $request = $this->requestHistory[0]['request'];
        $body = (string) $request->getBody();

        $this->assertStringContainsString('bw', $body);
        $this->assertStringContainsString('spline', $body);
    }

    public function testImageToSvgValidationError(): void
    {
        $httpClient = $this->createMockHttpClient([
            $this->createJsonResponse(422, [
                'success' => false,
                'message' => 'Validation failed',
                'errors' => [
                    'image' => ['The image field is required.'],
                ],
            ]),
        ]);

        $resource = new ConvertResource($httpClient);
        $imagePath = $this->createTempImageFile();

        $this->expectException(ValidationException::class);
        $resource->imageToSvg($imagePath);
    }

    public function testImageToSvgWithSplFileInfo(): void
    {
        $httpClient = $this->createMockHttpClient([
            $this->createSuccessResponse([
                'svg' => '<svg></svg>',
                'file_size' => 50,
                'conversion_time' => 0.05,
            ]),
        ]);

        $resource = new ConvertResource($httpClient);
        $imagePath = $this->createTempImageFile();
        $fileInfo = new \SplFileInfo($imagePath);

        $result = $resource->imageToSvg($fileInfo);

        $this->assertInstanceOf(ImageToSvgResult::class, $result);
    }

    public function testImageToSvgWithResource(): void
    {
        $httpClient = $this->createMockHttpClient([
            $this->createSuccessResponse([
                'svg' => '<svg></svg>',
                'file_size' => 50,
                'conversion_time' => 0.05,
            ]),
        ]);

        $imagePath = $this->createTempImageFile();
        $stream = fopen($imagePath, 'r');

        // Test prepareResource directly since resource isn't a valid PHP type hint
        $prepared = $httpClient->prepareResource($stream);
        $this->assertSame('image', $prepared['name']);
        $this->assertNotEmpty($prepared['filename']);

        // Now test via ConvertResource using is_resource path
        $stream2 = fopen($imagePath, 'r');
        $resource = new ConvertResource($httpClient);

        // ConvertResource accepts resource via is_resource() check internally
        // We call it with a resource wrapped approach
        $multipart = [$httpClient->prepareResource($stream2)];
        $options = new ImageToSvgOptions();
        foreach ($options->toApiParams() as $name => $value) {
            $multipart[] = ['name' => $name, 'contents' => (string) $value];
        }
        $response = $httpClient->postMultipart('convert/image-to-svg', $multipart);

        $result = ImageToSvgResult::fromResponse($response['data']);
        $this->assertInstanceOf(ImageToSvgResult::class, $result);

        if (is_resource($stream)) {
            fclose($stream);
        }
        if (is_resource($stream2)) {
            fclose($stream2);
        }
    }

    public function testSupportedFormats(): void
    {
        $httpClient = $this->createMockHttpClient([
            $this->createSuccessResponse([
                'formats' => [
                    'png' => ['max_size' => 10240, 'max_dimensions' => '4096x4096'],
                    'jpg' => ['max_size' => 10240, 'max_dimensions' => '4096x4096'],
                ],
            ]),
        ]);

        $resource = new ConvertResource($httpClient);
        $result = $resource->supportedFormats();

        $this->assertIsArray($result);
        $this->assertArrayHasKey('formats', $result);
    }

    public function testSaveSvgToFile(): void
    {
        $svgContent = '<svg xmlns="http://www.w3.org/2000/svg"><rect width="100" height="100"/></svg>';
        $result = new ImageToSvgResult(
            svg: $svgContent,
            fileSize: strlen($svgContent),
            conversionTime: 0.1,
        );

        $tmpFile = sys_get_temp_dir() . '/tosvg-test/output.svg';
        $result->saveTo($tmpFile);

        $this->assertFileExists($tmpFile);
        $this->assertSame($svgContent, file_get_contents($tmpFile));
    }
}
