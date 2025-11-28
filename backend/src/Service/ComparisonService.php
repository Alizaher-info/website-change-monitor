<?php

namespace App\Service;

use App\Entity\Url;
use App\Entity\CrawlResult;
use App\Entity\ChangeDetection;
use App\Repository\CrawlResultRepository;
use App\Repository\ChangeDetectionRepository;
use App\Exception\CrawlException;
use App\Exception\LlmApiException;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;

class ComparisonService
{
    public function __construct(
        private CrawlerService $crawlerService,
        private LlmService $llmService,
        private CrawlResultRepository $crawlResultRepository,
        private ChangeDetectionRepository $changeDetectionRepository,
        private EntityManagerInterface $entityManager,
        private LoggerInterface $logger
    ) {
    }

    public function crawlAndCompare(Url $url): CrawlResult
    {
        $this->logger->info('Starting crawl and compare', ['url_id' => $url->getId()]);

        // Create new crawl result
        $crawlResult = new CrawlResult();
        $crawlResult->setUrl($url);

        try {
            // Crawl the URL
            $content = $this->crawlerService->crawlUrl($url->getUrl());
            $crawlResult->setContent($content);
            $crawlResult->setStatus('success');
            $crawlResult->setHttpStatusCode(200);

            // Save crawl result
            $this->crawlResultRepository->save($crawlResult, true);

            // Update last crawled timestamp
            $url->setLastCrawledAt(new \DateTimeImmutable());
            $this->entityManager->flush();

            // Check for previous crawl
            $previousCrawl = $this->findPreviousCrawl($url, $crawlResult);

            if ($previousCrawl) {
                $this->logger->info('Previous crawl found, comparing', [
                    'url_id' => $url->getId(),
                    'previous_crawl_id' => $previousCrawl->getId()
                ]);

                $this->compareAndSave($url, $previousCrawl, $crawlResult);
            } else {
                $this->logger->info('No previous crawl found, skipping comparison', [
                    'url_id' => $url->getId()
                ]);
            }

        } catch (CrawlException $e) {
            $this->logger->error('Crawl failed', [
                'url_id' => $url->getId(),
                'error' => $e->getMessage()
            ]);

            $crawlResult->setStatus('failed');
            $crawlResult->setErrorMessage($e->getMessage());
            $crawlResult->setHttpStatusCode($e->getCode());
            $this->crawlResultRepository->save($crawlResult, true);

            throw $e;
        }

        return $crawlResult;
    }

    private function findPreviousCrawl(Url $url, CrawlResult $currentCrawl): ?CrawlResult
    {
        $results = $this->crawlResultRepository->findByUrl($url, 2);

        foreach ($results as $result) {
            if ($result->getId() !== $currentCrawl->getId() && $result->getStatus() === 'success') {
                return $result;
            }
        }

        return null;
    }

    private function compareAndSave(Url $url, CrawlResult $oldCrawl, CrawlResult $newCrawl): void
    {
        try {
            $oldContent = $oldCrawl->getContent();
            $newContent = $newCrawl->getContent();

            // Check if content actually changed
            if ($oldContent === $newContent) {
                $this->logger->info('Content unchanged', ['url_id' => $url->getId()]);
                return;
            }

            // Try LLM comparison
            try {
                $description = $this->llmService->compareTexts($oldContent, $newContent);
                $status = 'completed';
            } catch (LlmApiException $e) {
                $this->logger->warning('LLM comparison failed, using fallback', [
                    'url_id' => $url->getId(),
                    'error' => $e->getMessage()
                ]);

                $description = $this->llmService->generateSimpleDiff($oldContent, $newContent);
                $status = 'fallback';
            }

            // Save change detection
            $changeDetection = new ChangeDetection();
            $changeDetection->setUrl($url);
            $changeDetection->setOldCrawl($oldCrawl);
            $changeDetection->setNewCrawl($newCrawl);
            $changeDetection->setAiDescription($description);
            $changeDetection->setStatus($status);

            $this->changeDetectionRepository->save($changeDetection, true);

            $this->logger->info('Change detection saved', [
                'url_id' => $url->getId(),
                'change_detection_id' => $changeDetection->getId(),
                'status' => $status
            ]);

        } catch (\Exception $e) {
            $this->logger->error('Comparison failed', [
                'url_id' => $url->getId(),
                'error' => $e->getMessage()
            ]);
        }
    }
}
