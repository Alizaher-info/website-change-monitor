<?php

namespace App\Service;

use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Component\DomCrawler\Crawler;
use App\Exception\CrawlException;
use Psr\Log\LoggerInterface;

class CrawlerService
{
    public function __construct(
        private HttpClientInterface $httpClient,
        private LoggerInterface $logger
    ) {
    }

    public function crawlUrl(string $url): string
    {
        try {
            $this->logger->info('Starting crawl', ['url' => $url]);

            $response = $this->httpClient->request('GET', $url, [
                'timeout' => 30,
                'max_redirects' => 5,
                'headers' => [
                    'User-Agent' => 'Mozilla/5.0 (Website-Change-Monitor/1.0)',
                ],
            ]);

            $statusCode = $response->getStatusCode();

            if ($statusCode !== 200) {
                throw CrawlException::httpError($url, $statusCode);
            }

            $html = $response->getContent();
            $text = $this->extractText($html);

            $this->logger->info('Crawl successful', [
                'url' => $url,
                'text_length' => strlen($text)
            ]);

            return $text;

        } catch (\Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface $e) {
            $this->logger->error('Transport error', ['url' => $url, 'error' => $e->getMessage()]);
            throw CrawlException::networkError($url, $e->getMessage());
        } catch (\Symfony\Contracts\HttpClient\Exception\HttpExceptionInterface $e) {
            $statusCode = $e->getResponse()->getStatusCode();
            $this->logger->error('HTTP error', ['url' => $url, 'status' => $statusCode]);
            throw CrawlException::httpError($url, $statusCode);
        }
    }

    private function extractText(string $html): string
    {
        try {
            $crawler = new Crawler($html);

            // Remove script and style tags
            $crawler->filter('script, style, noscript')->each(function (Crawler $node) {
                foreach ($node as $domNode) {
                    $domNode->parentNode->removeChild($domNode);
                }
            });

            // Extract text from body
            $text = $crawler->filter('body')->count() > 0
                ? $crawler->filter('body')->text()
                : $crawler->text();

            // Clean up whitespace
            $text = preg_replace('/\s+/', ' ', $text);
            $text = trim($text);

            return $text;

        } catch (\Exception $e) {
            $this->logger->error('Text extraction failed', ['error' => $e->getMessage()]);
            throw CrawlException::parsingError('');
        }
    }
}
