<?php
namespace App\Repository;

use App\Entity\Client;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class ClientRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Client::class);
    }

    /** @return Client[] */
    public function findActive(): array
    {
        return $this->createQueryBuilder('c')
            ->andWhere('c.isBlocked = false')
            ->orderBy('c.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /** @return Client[] */
    public function findBlocked(): array
    {
        return $this->createQueryBuilder('c')
            ->andWhere('c.isBlocked = true')
            ->orderBy('c.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Liste admin avec filtres et pagination
     * @return Client[]
     */
    public function findForAdmin(?string $status, ?string $q, int $limit, int $offset): array
    {
        $qb = $this->createQueryBuilder('c');

        if ($status === 'blocked') {
            $qb->andWhere('c.isBlocked = true');
        } elseif ($status === 'active') {
            $qb->andWhere('c.isBlocked = false');
        }

        if ($q) {
            $q = strtolower(trim($q));
            $qb->andWhere('LOWER(c.phone) LIKE :q')
                ->setParameter('q', '%'.$q.'%');
        }

        return $qb->orderBy('c.createdAt', 'DESC')
            ->setFirstResult($offset)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function countForAdmin(?string $status, ?string $q): int
    {
        $qb = $this->createQueryBuilder('c')
            ->select('COUNT(c.id)');

        if ($status === 'blocked') {
            $qb->andWhere('c.isBlocked = true');
        } elseif ($status === 'active') {
            $qb->andWhere('c.isBlocked = false');
        }

        if ($q) {
            $q = strtolower(trim($q));
            $qb->andWhere('LOWER(c.phone) LIKE :q')
                ->setParameter('q', '%'.$q.'%');
        }

        return (int) $qb->getQuery()->getSingleScalarResult();
    }
}
