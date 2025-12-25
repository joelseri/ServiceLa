<?php
namespace App\Repository;

use App\Entity\Provider;
use App\Service\SearchService;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class ProviderRepository extends ServiceEntityRepository
{
    public function __construct(
        ManagerRegistry $registry,
        private SearchService $searchService
    ) {
        parent::__construct($registry, Provider::class);
    }

    /**
     * Recherche les prestataires par catégorie (métier) et zone géographique
     */
    public function findByCategoryAndZone(?string $category, ?string $zone): array
    {
        $qb = $this->createQueryBuilder('p')
            ->andWhere('p.status = :status')
            ->setParameter('status', 'active');

        if ($category) {
            $qb->andWhere('p.category = :category')
               ->setParameter('category', $category);
        }

        if ($zone) {
            $qb->andWhere('p.zone = :zone')
               ->setParameter('zone', $zone);
        }

        $qb->orderBy('p.name', 'ASC');

        return $qb->getQuery()->getResult();
    }

    /**
     * Recherche avancée : nom, catégorie, description, zone
     */
    public function searchProviders(?string $search, ?string $category, ?string $zone): array
    {
        $search = $this->searchService->sanitizeSearch($search);

        $qb = $this->createQueryBuilder('p')
            ->andWhere('p.status = :status')
            ->setParameter('status', 'active');

        if ($search) {
            // Récupère les catégories correspondantes de manière sécurisée
            $searchCategories = $this->searchService->getCategoriesFromSearch($search);

            if (!empty($searchCategories)) {
                $categoryIds = array_map(fn($cat) => $cat->getId(), $searchCategories);
                
                // Recherche par catégories mappées OU recherche textuelle
                $qb->andWhere(
                    $qb->expr()->orX(
                        $qb->expr()->in('p.category', ':searchCategories'),
                        $qb->expr()->like('LOWER(p.name)', ':searchTerm'),
                        $qb->expr()->like('LOWER(p.description)', ':searchTerm'),
                        $qb->expr()->like('LOWER(p.category)', ':searchTerm')
                    )
                )
                ->setParameter('searchCategories', $categoryIds)
                ->setParameter('searchTerm', '%' . strtolower($search) . '%');
            } else {
                // Recherche textuelle dans nom, description, catégorie, zone
                $qb->andWhere(
                    $qb->expr()->orX(
                        $qb->expr()->like('LOWER(p.name)', ':searchTerm'),
                        $qb->expr()->like('LOWER(p.description)', ':searchTerm'),
                        $qb->expr()->like('LOWER(p.category)', ':searchTerm'),
                        $qb->expr()->like('LOWER(p.zone)', ':searchTerm')
                    )
                )
                ->setParameter('searchTerm', '%' . strtolower($search) . '%');
            }
        }

        if ($category) {
            $qb->andWhere('p.category = :category')
               ->setParameter('category', $category);
        }

        if ($zone) {
            $qb->andWhere('p.zone = :zone')
               ->setParameter('zone', $zone);
        }

        // Priorité : vérifiés en premier, puis par note
        $qb->orderBy('p.isVerified', 'DESC')
           ->addOrderBy('p.ratingAverage', 'DESC')
           ->addOrderBy('p.name', 'ASC');

        return $qb->getQuery()->getResult();
    }

    /**
     * Version paginée
     */
    public function findByCategoryAndZonePaginated(?string $category, ?string $zone, int $limit = 10, int $offset = 0): array
    {
        $qb = $this->createQueryBuilder('p')
            ->andWhere('p.status = :status')
            ->setParameter('status', 'active');

        if ($category) {
            $qb->andWhere('p.category = :category')
               ->setParameter('category', $category);
        }

        if ($zone) {
            $qb->andWhere('p.zone = :zone')
               ->setParameter('zone', $zone);
        }

        $qb->setFirstResult($offset)
           ->setMaxResults($limit)
           ->orderBy('p.name', 'ASC');

        return $qb->getQuery()->getResult();
    }

    /**
     * Liste admin avec filtres et pagination
     * @return Provider[]
     */
    public function findForAdmin(?string $status, ?string $q, int $limit, int $offset): array
    {
        $qb = $this->createQueryBuilder('p');

        if ($status && in_array($status, ['active','blocked'], true)) {
            $qb->andWhere('p.status = :status')->setParameter('status', $status);
        }

        if ($q) {
            $q = strtolower(trim($q));
            $qb->andWhere(
                $qb->expr()->orX(
                    $qb->expr()->like('LOWER(p.name)', ':q'),
                    $qb->expr()->like('LOWER(p.phone)', ':q'),
                    $qb->expr()->like('LOWER(p.category)', ':q'),
                    $qb->expr()->like('LOWER(p.zone)', ':q')
                )
            )
            ->setParameter('q', '%'.$q.'%');
        }

        return $qb->orderBy('p.createdAt', 'DESC')
            ->setFirstResult($offset)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function countForAdmin(?string $status, ?string $q): int
    {
        $qb = $this->createQueryBuilder('p')
            ->select('COUNT(p.id)');

        if ($status && in_array($status, ['active','blocked'], true)) {
            $qb->andWhere('p.status = :status')->setParameter('status', $status);
        }

        if ($q) {
            $q = strtolower(trim($q));
            $qb->andWhere(
                $qb->expr()->orX(
                    $qb->expr()->like('LOWER(p.name)', ':q'),
                    $qb->expr()->like('LOWER(p.phone)', ':q'),
                    $qb->expr()->like('LOWER(p.category)', ':q'),
                    $qb->expr()->like('LOWER(p.zone)', ':q')
                )
            )
            ->setParameter('q', '%'.$q.'%');
        }

        return (int) $qb->getQuery()->getSingleScalarResult();
    }
}
