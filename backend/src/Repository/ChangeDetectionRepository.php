<?php

namespace App\Repository;

use App\Entity\ChangeDetection;
use App\Entity\Url;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class ChangeDetectionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ChangeDetection::class);
    }

    public function save(ChangeDetection $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function findByUrl(Url $url, int $limit = 20): array
    {
        return $this->createQueryBuilder('cd')
            ->andWhere('cd.url = :url')
            ->setParameter('url', $url)
            ->orderBy('cd.detectedAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }
}
