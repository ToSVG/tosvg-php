<?php

declare(strict_types=1);

namespace ToSVG\Exceptions;

/**
 * Thrown on bad request (HTTP 400).
 *
 * Error codes: VALIDATION_ERROR, UNSUPPORTED_FORMAT, FILE_TOO_LARGE
 */
class BadRequestException extends ToSVGException
{
    public function __construct(
        string $message = 'Bad request',
        ?string $errorCode = null,
        ?\Throwable $previous = null,
    ) {
        parent::__construct(
            message: $message,
            statusCode: 400,
            errorCode: $errorCode,
            previous: $previous,
        );
    }
}
