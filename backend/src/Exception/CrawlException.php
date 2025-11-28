<?php

namespace App\Exception;

class CrawlException extends \RuntimeException
{
    public static function httpError(string $url, int $statusCode, string $message = ''): self
    {
        return new self(
            sprintf('Failed to crawl URL "%s": HTTP %d %s', $url, $statusCode, $message),
            $statusCode
        );
    }

    public static function timeout(string $url): self
    {
        return new self(sprintf('Timeout while crawling URL "%s"', $url));
    }

    public static function networkError(string $url, string $message): self
    {
        return new self(sprintf('Network error while crawling "%s": %s', $url, $message));
    }

    public static function parsingError(string $url): self
    {
        return new self(sprintf('Failed to parse content from URL "%s"', $url));
    }
}
