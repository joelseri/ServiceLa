<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use App\Repository\ProviderRepository;
use App\Repository\CategoryRepository;
use App\Repository\ZoneRepository;

class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function index(
        Request $request,
        ProviderRepository $providerRepository,
        CategoryRepository $categoryRepository,
        ZoneRepository $zoneRepository
    ): Response {
        // Récupérer les valeurs de recherche
        $search = $request->query->get('search', '');
        $category = $request->query->get('category', null);
        $zone = $request->query->get('zone', null);

        // Utiliser la recherche avancée si un terme de recherche est fourni
        if ($search) {
            $providers = $providerRepository->searchProviders($search, $category, $zone);
        } else {
            $providers = $providerRepository->findByCategoryAndZone($category, $zone);
        }

        // Conserver uniquement les 10 derniers prestataires inscrits
        usort($providers, fn($a, $b) => $b->getCreatedAt() <=> $a->getCreatedAt());
        $providers = array_slice($providers, 0, 10);

        // Récupérer toutes les catégories et zones depuis les repositories
        $categories = array_map(fn($c) => $c->getName(), $categoryRepository->findAll());
        $zones = array_map(fn($z) => $z->getName(), $zoneRepository->findAllZones());

        return $this->render('home/index.html.twig', [
            'providers' => $providers,
            'search' => $search,
            'selectedCategory' => $category,
            'selectedZone' => $zone,
            'categories' => $categories,
            'zones' => $zones,
        ]);
    }
}
