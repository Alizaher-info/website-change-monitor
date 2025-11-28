<?php

namespace App\Controller;

use App\Entity\Url;
use App\Repository\UrlRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/urls')]
class UrlController extends AbstractController
{
    public function __construct(
        private UrlRepository $urlRepository,
        private EntityManagerInterface $em,
        private ValidatorInterface $validator
    ) {}

    #[Route('', name: 'api_urls_collection_get', methods: ['GET'])]
    public function getCollection(): JsonResponse
    {
        $urls = $this->urlRepository->findAll();
        
        return $this->json([
            'hydra:member' => array_map(fn(Url $url) => [
                'id' => $url->getId(),
                'url' => $url->getUrl(),
                'name' => $url->getName(),
                'active' => $url->isActive(),
                'createdAt' => $url->getCreatedAt()?->format('c'),
                'lastCrawledAt' => $url->getLastCrawledAt()?->format('c'),
            ], $urls),
            'hydra:totalItems' => count($urls)
        ]);
    }

    #[Route('/{id}', name: 'api_urls_item_get', methods: ['GET'])]
    public function getItem(int $id): JsonResponse
    {
        $url = $this->urlRepository->find($id);
        
        if (!$url) {
            return $this->json(['error' => 'URL not found'], Response::HTTP_NOT_FOUND);
        }
        
        return $this->json([
            'id' => $url->getId(),
            'url' => $url->getUrl(),
            'name' => $url->getName(),
            'active' => $url->isActive(),
            'createdAt' => $url->getCreatedAt()?->format('c'),
            'lastCrawledAt' => $url->getLastCrawledAt()?->format('c'),
        ]);
    }

    #[Route('', name: 'api_urls_collection_post', methods: ['POST'])]
    public function postCollection(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        
        if (!$data) {
            return $this->json(['error' => 'Invalid JSON'], Response::HTTP_BAD_REQUEST);
        }
        
        $url = new Url();
        $url->setUrl($data['url'] ?? '');
        $url->setName($data['name'] ?? '');
        $url->setActive($data['active'] ?? true);
        
        $errors = $this->validator->validate($url);
        
        if (count($errors) > 0) {
            $errorMessages = [];
            foreach ($errors as $error) {
                $errorMessages[$error->getPropertyPath()] = $error->getMessage();
            }
            return $this->json(['errors' => $errorMessages], Response::HTTP_BAD_REQUEST);
        }
        
        $this->em->persist($url);
        $this->em->flush();
        
        return $this->json([
            'id' => $url->getId(),
            'url' => $url->getUrl(),
            'name' => $url->getName(),
            'active' => $url->isActive(),
            'createdAt' => $url->getCreatedAt()?->format('c'),
        ], Response::HTTP_CREATED);
    }

    #[Route('/{id}', name: 'api_urls_item_delete', methods: ['DELETE'])]
    public function deleteItem(int $id): JsonResponse
    {
        $url = $this->urlRepository->find($id);
        
        if (!$url) {
            return $this->json(['error' => 'URL not found'], Response::HTTP_NOT_FOUND);
        }
        
        $this->em->remove($url);
        $this->em->flush();
        
        return $this->json(null, Response::HTTP_NO_CONTENT);
    }
}
