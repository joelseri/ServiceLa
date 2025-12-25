<?php

namespace App\Controller;

use App\Entity\Zone;
use App\Form\ZoneType;
use App\Repository\ZoneRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/zone', name: 'admin_zone_')]
#[IsGranted('ROLE_ADMIN')]
class AdminZoneController extends AbstractController
{
    #[Route('/', name: 'index', methods: ['GET'])]
    public function index(Request $request, ZoneRepository $zoneRepository): Response
    {
        $page = max(1, (int) $request->query->get('page', 1));
        $limit = max(1, (int) $request->query->get('per_page', 10));
        $offset = ($page - 1) * $limit;

        $total = $zoneRepository->countAll();
        $zones = $zoneRepository->findPaginated($limit, $offset);
        $totalPages = (int) ceil(max(1, $total) / $limit);

        return $this->render('admin/zone/index.html.twig', [
            'zones' => $zones,
            'pagination' => [
                'page' => $page,
                'total' => $total,
                'pages' => $totalPages,
                'limit' => $limit,
            ],
        ]);
    }

    #[Route('/new', name: 'new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $zone = new Zone();
        $form = $this->createForm(ZoneType::class, $zone);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($zone);
            $entityManager->flush();

            $this->addFlash('success', 'Zone créée avec succès!');
            return $this->redirectToRoute('admin_zone_index');
        }

        return $this->render('admin/zone/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/{id}/edit', name: 'edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Zone $zone, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(ZoneType::class, $zone);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            $this->addFlash('success', 'Zone mise à jour avec succès!');
            return $this->redirectToRoute('admin_zone_index');
        }

        return $this->render('admin/zone/edit.html.twig', [
            'form' => $form,
            'zone' => $zone,
        ]);
    }

    #[Route('/{id}/delete', name: 'delete', methods: ['POST'])]
    public function delete(Request $request, Zone $zone, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete' . $zone->getId(), $request->request->get('_token'))) {
            $entityManager->remove($zone);
            $entityManager->flush();
            $this->addFlash('success', 'Zone supprimée avec succès!');
        }

        return $this->redirectToRoute('admin_zone_index');
    }
}
