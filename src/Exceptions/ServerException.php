<?php

declare(strict_types=1);

namespace ToSVG\Exceptions;

/**
 * Thrown on server errors (HTTP 500, 502, 503, 504).
 *
 * Note: For 502/503/504, the response body may not be valid JSON.
 * In that case, the exception message will contain the raw status code info.
 */
class ServerException extends ToSVGException
{
    public function __construct(
        string $message = 'Server error',
        int $statusCode = 500,
        ?string $errorCode = null,
        ?\Throwable $previous = null,
    ) {
        parent::__construct(
            message: $message,
            statusCode: $statusCode,
            errorCode: $errorCode,
            previous: $previous,
        );
    }
}
