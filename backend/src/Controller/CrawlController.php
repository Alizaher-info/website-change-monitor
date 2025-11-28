<?php

namespace App\Controller;

use App\Repository\UrlRepository;
use App\Service\ComparisonService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/api/urls')]
class CrawlController extends AbstractController
{
    public function __construct(
        private UrlRepository $urlRepository,
        private ComparisonService $comparisonService,
        private EntityManagerInterface $em
    ) {}

    #[Route('/{id}/crawl', name: 'api_urls_crawl', methods: ['POST'])]
    public function crawl(int $id): JsonResponse
    {
        $url = $this->urlRepository->find($id);
        
        if (!$url) {
            return $this->json(['error' => 'URL not found'], Response::HTTP_NOT_FOUND);
        }

        try {
            // Crawl und Compare ausführen
            $crawlResult = $this->comparisonService->crawlAndCompare($url);
            
            // Refresh URL entity to get updated lastCrawledAt
            $this->em->refresh($url);
            
            // Find latest change detection for this URL
            $changeDetection = $this->em->getRepository(\App\Entity\ChangeDetection::class)
                ->findOneBy(['url' => $url], ['detectedAt' => 'DESC']);
            
            return $this->json([
                'success' => true,
                'url' => [
                    'id' => $url->getId(),
                    'url' => $url->getUrl(),
                    'lastCrawledAt' => $url->getLastCrawledAt()?->format('c'),
                ],
                'crawl' => [
                    'id' => $crawlResult->getId(),
                    'status' => $crawlResult->getStatus(),
                    'crawledAt' => $crawlResult->getCrawledAt()->format('c'),
                    'contentLength' => strlen($crawlResult->getContent() ?? ''),
                    'hasChanges' => $changeDetection !== null,
                ],
                'changeDetection' => $changeDetection ? [
                    'id' => $changeDetection->getId(),
                    'description' => $changeDetection->getAiDescription(),
                    'status' => $changeDetection->getStatus(),
                    'detectedAt' => $changeDetection->getDetectedAt()->format('c'),
                ] : null,
            ]);
            
        } catch (\App\Exception\CrawlException $e) {
            return $this->json([
                'error' => 'Crawl failed',
                'message' => $e->getMessage()
            ], Response::HTTP_BAD_REQUEST);
            
        } catch (\App\Exception\LlmApiException $e) {
            return $this->json([
                'error' => 'LLM analysis failed',
                'message' => $e->getMessage(),
                'fallback' => 'Simple diff was used instead'
            ], Response::HTTP_SERVICE_UNAVAILABLE);
            
        } catch (\Exception $e) {
            return $this->json([
                'error' => 'Internal error',
                'message' => $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/{id}/history', name: 'api_urls_history', methods: ['GET'])]
    public function history(int $id): JsonResponse
    {
        $url = $this->urlRepository->find($id);
        
        if (!$url) {
            return $this->json(['error' => 'URL not found'], Response::HTTP_NOT_FOUND);
        }

        $crawlResults = [];
        foreach ($url->getCrawlResults() as $crawl) {
            $crawlResults[] = [
                'id' => $crawl->getId(),
                'status' => $crawl->getStatus(),
                'crawledAt' => $crawl->getCrawledAt()->format('c'),
                'contentLength' => strlen($crawl->getContent() ?? ''),
                'httpStatusCode' => $crawl->getHttpStatusCode(),
                'errorMessage' => $crawl->getErrorMessage(),
            ];
        }

        return $this->json([
            'url' => [
                'id' => $url->getId(),
                'url' => $url->getUrl(),
                'name' => $url->getName(),
            ],
            'crawlResults' => $crawlResults,
            'totalCrawls' => count($crawlResults),
        ]);
    }
}
