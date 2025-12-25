<?php

namespace App\Controller;

use App\Entity\Client;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Psr\Log\LoggerInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/clients', name: 'admin_client_')]
#[IsGranted('ROLE_ADMIN')]
class AdminClientController extends AbstractController
{
    #[Route('/', name: 'index', methods: ['GET'])]
    public function index(Request $request, EntityManagerInterface $em): Response
    {
        $repo = $em->getRepository(Client::class);
        $status = $request->query->get('status');
        $q = $request->query->get('q');
        $page = max(1, (int) $request->query->get('page', 1));
        $limit = max(1, (int) $request->query->get('per_page', 10));
        $offset = ($page - 1) * $limit;

        if (!method_exists($repo, 'findForAdmin')) {
            $clients = $repo->findBy([], ['createdAt' => 'DESC']);
            $total = count($clients);
        } else {
            $total = $repo->countForAdmin($status, $q);
            $clients = $repo->findForAdmin($status, $q, $limit, $offset);
        }
        $totalPages = (int) ceil(max(1, $total) / $limit);

        return $this->render('admin/client/index.html.twig', [
            'clients' => $clients,
            'filters' => [ 'status' => $status, 'q' => $q, 'per_page' => $limit ],
            'pagination' => [ 'page' => $page, 'total' => $total, 'pages' => $totalPages, 'limit' => $limit ],
        ]);
    }

    #[Route('/export', name: 'export', methods: ['GET'])]
    public function export(Request $request, EntityManagerInterface $em): Response
    {
        $repo = $em->getRepository(Client::class);
        $status = $request->query->get('status');
        $q = $request->query->get('q');
        if (!method_exists($repo, 'findForAdmin')) {
            $clients = $repo->findBy([], ['createdAt' => 'DESC']);
        } else {
            $clients = $repo->findForAdmin($status, $q, 10000, 0);
        }

        $csv = fopen('php://temp', 'r+');
        fputcsv($csv, ['ID','Téléphone','Bloqué','Inscription']);
        foreach ($clients as $c) {
            fputcsv($csv, [
                $c->getId(),
                $c->getPhone(),
                $c->isBlocked() ? 'oui' : 'non',
                $c->getCreatedAt()?->format('Y-m-d H:i')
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
                'Content-Disposition' => 'attachment; filename="clients.csv"'
            ]
        );
    }

    #[Route('/{id}/block', name: 'block', methods: ['POST'])]
    public function block(
        Client $client,
        Request $request,
        EntityManagerInterface $em,
        #[Autowire(service: 'monolog.logger.admin_audit')] LoggerInterface $adminAuditLogger
    ): Response
    {
        if (!$this->isCsrfTokenValid('block_client_' . $client->getId(), $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide');
        }
        $client->setIsBlocked(true);
        $em->flush();
        $adminAuditLogger->info('Client bloqué', ['clientId' => $client->getId(), 'by' => $this->getUser()?->getUserIdentifier()]);
        $this->addFlash('warning', 'Client bloqué.');

        return $this->redirectToRoute('admin_client_index');
    }

    #[Route('/{id}/unblock', name: 'unblock', methods: ['POST'])]
    public function unblock(
        Client $client,
        Request $request,
        EntityManagerInterface $em,
        #[Autowire(service: 'monolog.logger.admin_audit')] LoggerInterface $adminAuditLogger
    ): Response
    {
        if (!$this->isCsrfTokenValid('unblock_client_' . $client->getId(), $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide');
        }
        $client->setIsBlocked(false);
        $em->flush();
        $adminAuditLogger->info('Client débloqué', ['clientId' => $client->getId(), 'by' => $this->getUser()?->getUserIdentifier()]);
        $this->addFlash('success', 'Client débloqué.');

        return $this->redirectToRoute('admin_client_index');
    }
}
