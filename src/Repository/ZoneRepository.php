<?php

namespace App\Repository;

use App\Entity\Zone;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class ZoneRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Zone::class);
    }

    /**
     * Récupère toutes les zones
     */
    public function findAllZones(): array
    {
        return $this->createQueryBuilder('z')
            ->orderBy('z.name', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function countAll(): int
    {
        return (int) $this->createQueryBuilder('z')
            ->select('COUNT(z.id)')
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function findPaginated(int $limit, int $offset): array
    {
        return $this->createQueryBuilder('z')
            ->orderBy('z.name', 'ASC')
            ->setMaxResults($limit)
            ->setFirstResult($offset)
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouve une zone par code
     */
    public function findByCode(string $code): ?Zone
    {
        return $this->findOneBy(['code' => $code]);
    }
}
