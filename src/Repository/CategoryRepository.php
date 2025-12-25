<?php

namespace App\Repository;

use App\Entity\Category;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class CategoryRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Category::class);
    }

    /**
     * Trouve une catégorie par ses mots-clés de recherche
     */
    public function findBySearchKeyword(string $keyword): ?Category
    {
        return $this->createQueryBuilder('c')
            ->andWhere('JSON_CONTAINS(c.searchKeywords, :keyword) = 1')
            ->setParameter('keyword', '"' . strtolower($keyword) . '"')
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Récupère toutes les catégories avec leurs mots-clés
     */
    public function findAllWithKeywords(): array
    {
        return $this->createQueryBuilder('c')
            ->orderBy('c.name', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function countAll(): int
    {
        return (int) $this->createQueryBuilder('c')
            ->select('COUNT(c.id)')
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function findPaginated(int $limit, int $offset): array
    {
        return $this->createQueryBuilder('c')
            ->orderBy('c.name', 'ASC')
            ->setMaxResults($limit)
            ->setFirstResult($offset)
            ->getQuery()
            ->getResult();
    }
}
