<?php

namespace App\Controller;

use App\Entity\Provider;
use App\Form\ProviderType;
use App\Repository\ProviderRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Psr\Log\LoggerInterface;

#[Route('/admin/providers', name: 'admin_provider_')]
#[IsGranted('ROLE_ADMIN')]
class AdminProviderController extends AbstractController
{
    #[Route('/', name: 'index', methods: ['GET'])]
    public function index(Request $request, ProviderRepository $providerRepository): Response
    {
        $status = $request->query->get('status');
        $q = $request->query->get('q');
        $page = max(1, (int) $request->query->get('page', 1));
        $limit = max(1, (int) $request->query->get('per_page', 10));
        $offset = ($page - 1) * $limit;

        $total = $providerRepository->countForAdmin($status, $q);
        $providers = $providerRepository->findForAdmin($status, $q, $limit, $offset);
        $totalPages = (int) ceil(max(1, $total) / $limit);
        return $this->render('admin/provider/index.html.twig', [
            'providers' => $providers,
            'filters' => [ 'status' => $status, 'q' => $q, 'per_page' => $limit ],
            'pagination' => [ 'page' => $page, 'total' => $total, 'pages' => $totalPages, 'limit' => $limit ],
        ]);
    }

    #[Route('/export', name: 'export', methods: ['GET'])]
    public function export(Request $request, ProviderRepository $providerRepository): Response
    {
        $status = $request->query->get('status');
        $q = $request->query->get('q');
        // Export all filtered providers without pagination
        $providers = $providerRepository->findForAdmin($status, $q, 10000, 0);

        $csv = fopen('php://temp', 'r+');
        fputcsv($csv, ['ID','Nom','Téléphone','Métier','Zone','Statut','Créé le']);
        foreach ($providers as $p) {
            fputcsv($csv, [
                $p->getId(),
                $p->getName(),
                $p->getPhone(),
                $p->getCategory(),
                $p->getZone(),
                $p->getStatus(),
                $p->getCreatedAt()?->format('Y-m-d H:i')
            ]);
        }
        rewind($csv);
        $content = stream_get_contents($csv);
        fclose($csv);

        return new Response(
            $content,
            200,
            [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="providers.csv"'
            ]
        );
    }

    #[Route('/new', name: 'new', methods: ['GET','POST'])]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $provider = new Provider();
        $form = $this->createForm(ProviderType::class, $provider);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $provider->setStatus('active');
            $em->persist($provider);
            $em->flush();
            $this->addFlash('success', 'Prestataire créé.');
            return $this->redirectToRoute('admin_provider_index');
        }

        return $this->render('admin/provider/form.html.twig', [
            'form' => $form,
            'provider' => $provider,
            'is_edit' => false,
        ]);
    }

    #[Route('/{id}/edit', name: 'edit', methods: ['GET','POST'])]
    public function edit(Provider $provider, Request $request, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(ProviderType::class, $provider);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();
            $this->addFlash('success', 'Prestataire mis à jour.');
            return $this->redirectToRoute('admin_provider_index');
        }

        return $this->render('admin/provider/form.html.twig', [
            'form' => $form,
            'provider' => $provider,
            'is_edit' => true,
        ]);
    }

    #[Route('/{id}/block', name: 'block', methods: ['POST'])]
    public function block(
        Provider $provider,
        Request $request,
        EntityManagerInterface $em,
        #[Autowire(service: 'monolog.logger.admin_audit')] LoggerInterface $adminAuditLogger
    ): Response
    {
        if (!$this->isCsrfTokenValid('block_provider_' . $provider->getId(), $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide');
        }
        $provider->setStatus('blocked');
        $em->flush();
        $adminAuditLogger->info('Prestataire bloqué', ['providerId' => $provider->getId(), 'by' => $this->getUser()?->getUserIdentifier()]);
        $this->addFlash('warning', 'Prestataire bloqué.');
        return $this->redirectToRoute('admin_provider_index');
    }

    #[Route('/{id}/unblock', name: 'unblock', methods: ['POST'])]
    public function unblock(
        Provider $provider,
        Request $request,
        EntityManagerInterface $em,
        #[Autowire(service: 'monolog.logger.admin_audit')] LoggerInterface $adminAuditLogger
    ): Response
    {
        if (!$this->isCsrfTokenValid('unblock_provider_' . $provider->getId(), $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide');
        }
        $provider->setStatus('active');
        $em->flush();
        $adminAuditLogger->info('Prestataire débloqué', ['providerId' => $provider->getId(), 'by' => $this->getUser()?->getUserIdentifier()]);
        $this->addFlash('success', 'Prestataire débloqué.');
        return $this->redirectToRoute('admin_provider_index');
    }
}
