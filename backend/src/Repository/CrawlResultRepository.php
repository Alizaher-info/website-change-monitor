<?php

namespace App\Repository;

use App\Entity\CrawlResult;
use App\Entity\Url;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class CrawlResultRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CrawlResult::class);
    }

    public function save(CrawlResult $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function findLatestByUrl(Url $url): ?CrawlResult
    {
        return $this->createQueryBuilder('c')
            ->andWhere('c.url = :url')
            ->andWhere('c.status = :status')
            ->setParameter('url', $url)
            ->setParameter('status', 'success')
            ->orderBy('c.crawledAt', 'DESC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function findByUrl(Url $url, int $limit = 10): array
    {
        return $this->createQueryBuilder('c')
            ->andWhere('c.url = :url')
            ->setParameter('url', $url)
            ->orderBy('c.crawledAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }
}
