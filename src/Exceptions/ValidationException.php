<?php

declare(strict_types=1);

namespace ToSVG\Exceptions;

/**
 * Thrown when validation fails (HTTP 422).
 */
class ValidationException extends ToSVGException
{
    /**
     * @param array<string, string[]> $errors Field-level validation errors
     */
    public function __construct(
        string $message = 'Validation failed',
        public readonly array $errors = [],
        ?\Throwable $previous = null,
    ) {
        parent::__construct(
            message: $message,
            statusCode: 422,
            errorCode: null,
            previous: $previous,
        );
    }

    /**
     * Get validation errors for a specific field.
     *
     * @return string[]
     */
    public function getFieldErrors(string $field): array
    {
        return $this->errors[$field] ?? [];
    }

    /**
     * Check if a specific field has validation errors.
     */
    public function hasFieldErrors(string $field): bool
    {
        return isset($this->errors[$field]) && count($this->errors[$field]) > 0;
    }
}
