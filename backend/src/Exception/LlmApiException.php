<?php

namespace App\Exception;

class LlmApiException extends \RuntimeException
{
    public static function timeout(): self
    {
        return new self('LLM API request timed out');
    }

    public static function apiError(int $statusCode, string $message = ''): self
    {
        return new self(sprintf('LLM API error (HTTP %d): %s', $statusCode, $message));
    }

    public static function invalidResponse(string $reason = ''): self
    {
        return new self(sprintf('Invalid LLM API response: %s', $reason));
    }

    public static function quotaExceeded(): self
    {
        return new self('LLM API quota exceeded');
    }
}
