<?php

namespace App\Service;

use App\Repository\CategoryRepository;
use Doctrine\ORM\EntityManagerInterface;

class SearchService
{
    public function __construct(
        private CategoryRepository $categoryRepository,
        private EntityManagerInterface $entityManager,
    ) {}

    /**
     * Normalise une chaîne en supprimant les accents
     */
    private function normalizeString(string $str): string
    {
        $str = strtolower($str);
        // Supprime les accents
        $str = preg_replace('/[àâä]/i', 'a', $str);
        $str = preg_replace('/[èéêë]/i', 'e', $str);
        $str = preg_replace('/[ìîï]/i', 'i', $str);
        $str = preg_replace('/[òôö]/i', 'o', $str);
        $str = preg_replace('/[ùûü]/i', 'u', $str);
        $str = preg_replace('/[ç]/i', 'c', $str);
        $str = preg_replace('/[ý]/i', 'y', $str);
        
        return $str;
    }

    /**
     * Récupère les catégories correspondantes à la recherche (insensible aux accents)
     */
    public function getCategoriesFromSearch(?string $search): array
    {
        if (!$search) {
            return [];
        }

        $searchNormalized = $this->normalizeString($search);
        $categories = [];

        // Récupère toutes les catégories avec leurs mots-clés
        $allCategories = $this->categoryRepository->findAllWithKeywords();

        foreach ($allCategories as $category) {
            foreach ($category->getSearchKeywords() as $keyword) {
                $keywordNormalized = $this->normalizeString($keyword);
                if (strpos($searchNormalized, $keywordNormalized) !== false) {
                    $categories[$category->getId()] = $category;
                    break;
                }
            }
        }

        return array_values($categories);
    }

    /**
     * Sanitize une chaîne pour éviter les injections
     */
    public function sanitizeSearch(?string $search): ?string
    {
        if (!$search) {
            return null;
        }

        return trim(strip_tags($search));
    }
}
