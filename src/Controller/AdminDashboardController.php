<?php

namespace App\Controller;

use App\Entity\Booking;
use App\Entity\Client;
use App\Repository\CategoryRepository;
use App\Repository\ProviderRepository;
use App\Repository\ZoneRepository;
use DateTimeImmutable;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
class AdminDashboardController extends AbstractController
{
    #[Route('/admin', name: 'admin_dashboard', methods: ['GET'])]
    public function index(
        CategoryRepository $categoryRepository,
        ZoneRepository $zoneRepository,
        ProviderRepository $providerRepository,
        EntityManagerInterface $em,
        CacheInterface $cache
    ): Response {
        $stats = $cache->get('admin_dashboard_stats', function (ItemInterface $item) use ($categoryRepository, $zoneRepository, $providerRepository, $em) {
            $item->expiresAfter(60);
            $clientRepo = $em->getRepository(Client::class);
            $bookingRepo = $em->getRepository(Booking::class);

            return [
                'categoryCount' => $categoryRepository->count([]),
                'zoneCount' => $zoneRepository->count([]),
                'providerCount' => $providerRepository->count([]),
                'clientCount' => $clientRepo->count([]),
                'bookingCounts' => [
                    'total' => $bookingRepo->count([]),
                    'pending' => $bookingRepo->count(['status' => 'pending']),
                    'confirmed' => $bookingRepo->count(['status' => 'confirmed']),
                    'completed' => $bookingRepo->count(['status' => 'completed']),
                    'cancelled' => $bookingRepo->count(['status' => 'cancelled']),
                ],
                'activeProviders' => $providerRepository->count(['status' => 'active']),
                'blockedProviders' => $providerRepository->count(['status' => 'blocked']),
                'blockedClients' => $clientRepo->count(['isBlocked' => true]),
            ];
        });

        $categoryCount = $stats['categoryCount'];
        $zoneCount = $stats['zoneCount'];
        $providerCount = $stats['providerCount'];
        $clientCount = $stats['clientCount'];
        $bookingCounts = $stats['bookingCounts'];
        $activeProviders = $stats['activeProviders'];
        $blockedProviders = $stats['blockedProviders'];
        $blockedClients = $stats['blockedClients'];

        $clientRepo = $em->getRepository(Client::class);
        $bookingRepo = $em->getRepository(Booking::class);
        
        $latestProviders = $providerRepository->findBy([], ['createdAt' => 'DESC'], 5);
        $latestClients = $clientRepo->findBy([], ['createdAt' => 'DESC'], 5);

        $latestBookings = $bookingRepo->createQueryBuilder('b')
            ->addSelect('p', 'c')
            ->leftJoin('b.provider', 'p')
            ->leftJoin('b.client', 'c')
            ->orderBy('b.createdAt', 'DESC')
            ->setMaxResults(5)
            ->getQuery()
            ->getResult();

        $today = new DateTimeImmutable('today');
        $todayBookings = $bookingRepo->createQueryBuilder('b')
            ->select('COUNT(b.id)')
            ->andWhere('b.createdAt >= :today')
            ->setParameter('today', $today)
            ->getQuery()
            ->getSingleScalarResult();

        return $this->render('admin/dashboard.html.twig', [
            'categoryCount' => $categoryCount,
            'zoneCount' => $zoneCount,
            'providerCount' => $providerCount,
            'clientCount' => $clientCount,
            'bookingCounts' => $bookingCounts,
            'activeProviders' => $activeProviders,
            'blockedProviders' => $blockedProviders,
            'blockedClients' => $blockedClients,
            'latestProviders' => $latestProviders,
            'latestClients' => $latestClients,
            'latestBookings' => $latestBookings,
            'todayBookings' => $todayBookings,
        ]);
    }
}
