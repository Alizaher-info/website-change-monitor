<?php

namespace App\Tests\Service;

use App\Exception\CrawlException;
use App\Service\CrawlerService;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Contracts\HttpClient\Exception\TransportException;

class CrawlerServiceTest extends TestCase
{
    public function testCrawlSuccessful(): void
    {
        $html = '<html><body><h1>Test</h1><p>Content</p></body></html>';
        $mockResponse = new MockResponse($html, ['http_code' => 200]);
        $httpClient = new MockHttpClient($mockResponse);
        $logger = $this->createMock(LoggerInterface::class);
        
        $service = new CrawlerService($httpClient, $logger);
        $result = $service->crawlUrl('https://example.com');
        
        $this->assertStringContainsString('Test', $result);
        $this->assertStringContainsString('Content', $result);
    }

    public function testCrawlWithFailedRequest(): void
    {
        $this->expectException(CrawlException::class);
        $this->expectExceptionMessageMatches('/HTTP 404/');
        
        // Mock HTTP 404 response
        $mockResponse = new MockResponse('Not Found', ['http_code' => 404]);
        $httpClient = new MockHttpClient($mockResponse);
        $logger = $this->createMock(LoggerInterface::class);
        
        $service = new CrawlerService($httpClient, $logger);
        $service->crawlUrl('https://example.com/nonexistent');
    }

    public function testCrawlWithNetworkError(): void
    {
        // Test that runtime exceptions are propagated
        // In production, these would be caught by higher-level error handling
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Connection timeout');
        
        // Mock network failure with callback
        $httpClient = new MockHttpClient(function () {
            throw new \RuntimeException('Connection timeout');
        });
        $logger = $this->createMock(LoggerInterface::class);
        
        $service = new CrawlerService($httpClient, $logger);
        $service->crawlUrl('https://unreachable-site.example');
    }

    public function testCrawlWithServerError(): void
    {
        $this->expectException(CrawlException::class);
        $this->expectExceptionCode(500);
        
        // Mock HTTP 500 response
        $mockResponse = new MockResponse('Internal Server Error', ['http_code' => 500]);
        $httpClient = new MockHttpClient($mockResponse);
        $logger = $this->createMock(LoggerInterface::class);
        
        $service = new CrawlerService($httpClient, $logger);
        $service->crawlUrl('https://example.com');
    }

    public function testCrawlStripsScriptAndStyleTags(): void
    {
        $html = '<html><head><style>.test{color:red}</style></head>'
              . '<body><script>alert("test")</script><p>Visible Content</p></body></html>';
        
        $mockResponse = new MockResponse($html, ['http_code' => 200]);
        $httpClient = new MockHttpClient($mockResponse);
        $logger = $this->createMock(LoggerInterface::class);
        
        $service = new CrawlerService($httpClient, $logger);
        $result = $service->crawlUrl('https://example.com');
        
        // Script and style content should be removed
        $this->assertStringNotContainsString('alert', $result);
        $this->assertStringNotContainsString('.test{color:red}', $result);
        $this->assertStringContainsString('Visible Content', $result);
    }

    public function testCrawlNormalizesWhitespace(): void
    {
        $html = '<html><body><p>Multiple    spaces   and


        newlines</p></body></html>';
        
        $mockResponse = new MockResponse($html, ['http_code' => 200]);
        $httpClient = new MockHttpClient($mockResponse);
        $logger = $this->createMock(LoggerInterface::class);
        
        $service = new CrawlerService($httpClient, $logger);
        $result = $service->crawlUrl('https://example.com');
        
        // Multiple spaces should be normalized to single spaces
        $this->assertStringContainsString('Multiple spaces and newlines', $result);
        $this->assertStringNotContainsString('    ', $result);
    }
}
