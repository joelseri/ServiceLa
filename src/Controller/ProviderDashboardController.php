<?php

namespace App\Controller;

use App\Entity\Booking;
use App\Entity\Provider;
use App\Service\MetaWhatsAppService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ProviderDashboardController extends AbstractController
{
    #[Route('/prestataire/dashboard/{id}', name: 'provider_dashboard')]
    public function dashboard(Provider $provider): Response
    {
        // Récupérer toutes les réservations du prestataire
        $bookings = $provider->getBookings();

        // Statistiques de base
        $stats = [
            'total' => $bookings->count(),
            'pending' => $bookings->filter(fn($b) => $b->getStatus() === 'pending')->count(),
            'confirmed' => $bookings->filter(fn($b) => $b->getStatus() === 'confirmed')->count(),
            'rejected' => $bookings->filter(fn($b) => $b->getStatus() === 'rejected')->count(),
            'totalRevenue' => 0,
            'averagePrice' => 0,
            'conversionRate' => 0,
        ];

        // Calcul des revenus et prix moyen
        $confirmedBookings = $bookings->filter(fn($b) => $b->getStatus() === 'confirmed');
        foreach ($confirmedBookings as $booking) {
            $stats['totalRevenue'] += $booking->getPrice() ?? 0;
        }

        if ($stats['confirmed'] > 0) {
            $stats['averagePrice'] = round($stats['totalRevenue'] / $stats['confirmed']);
        }

        if ($stats['total'] > 0) {
            $stats['conversionRate'] = round(($stats['confirmed'] / $stats['total']) * 100);
        }

        // Statistiques mensuelles (dernier mois)
        $lastMonth = new \DateTime('-30 days');
        $monthlyBookings = $bookings->filter(function($b) use ($lastMonth) {
            return $b->getCreatedAt() >= \DateTimeImmutable::createFromMutable($lastMonth);
        });

        return $this->render('provider/dashboard.html.twig', [
            'provider' => $provider,
            'bookings' => $bookings,
            'stats' => $stats,
            'monthlyBookings' => $monthlyBookings->count(),
        ]);
    }

    #[Route('/prestataire/{id}/disponibilites', name: 'provider_availabilities')]
    public function availabilities(Provider $provider, EntityManagerInterface $entityManager): Response
    {
        // Jours de la semaine
        $days = [
            'monday' => 'Lundi',
            'tuesday' => 'Mardi',
            'wednesday' => 'Mercredi',
            'thursday' => 'Jeudi',
            'friday' => 'Vendredi',
            'saturday' => 'Samedi',
            'sunday' => 'Dimanche',
        ];

        // Grouper les disponibilités par jour
        $availabilitiesByDay = [];
        foreach ($provider->getAvailabilities() as $availability) {
            $day = $availability->getDayOfWeek();
            if (!isset($availabilitiesByDay[$day])) {
                $availabilitiesByDay[$day] = [];
            }
            $availabilitiesByDay[$day][] = $availability;
        }

        return $this->render('provider/availabilities.html.twig', [
            'provider' => $provider,
            'days' => $days,
            'availabilitiesByDay' => $availabilitiesByDay,
        ]);
    }

    #[Route('/prestataire/booking/{id}/accept', name: 'provider_accept_booking')]
    public function acceptBooking(
        Booking $booking,
        EntityManagerInterface $entityManager,
        MetaWhatsAppService $whatsAppService
    ): Response {
        // Mettre à jour le statut
        $booking->setStatus('confirmed');
        $entityManager->flush();

        // Envoyer notification au client
        $whatsAppService->sendBookingConfirmation(
            clientPhone: $booking->getClient()->getPhone(),
            providerName: $booking->getProvider()->getName(),
            status: 'confirmed'
        );

        $this->addFlash('success', '✅ Réservation acceptée et client notifié');

        return $this->redirectToRoute('provider_dashboard', ['id' => $booking->getProvider()->getId()]);
    }

    #[Route('/prestataire/booking/{id}/reject', name: 'provider_reject_booking')]
    public function rejectBooking(
        Booking $booking,
        EntityManagerInterface $entityManager,
        MetaWhatsAppService $whatsAppService
    ): Response {
        // Mettre à jour le statut
        $booking->setStatus('rejected');
        $entityManager->flush();

        // Envoyer notification au client
        $whatsAppService->sendBookingConfirmation(
            clientPhone: $booking->getClient()->getPhone(),
            providerName: $booking->getProvider()->getName(),
            status: 'rejected'
        );

        $this->addFlash('warning', '❌ Réservation refusée et client notifié');

        return $this->redirectToRoute('provider_dashboard', ['id' => $booking->getProvider()->getId()]);
    }

    #[Route('/prestataire/{id}/disponibilites/ajouter', name: 'provider_add_availability', methods: ['POST'])]
    public function addAvailability(
        Provider $provider,
        EntityManagerInterface $entityManager,
        Request $request
    ): Response {
        $day = $request->request->get('day');
        $startTime = $request->request->get('start_time');
        $endTime = $request->request->get('end_time');

        $availability = new \App\Entity\Availability();
        $availability->setProvider($provider);
        $availability->setDayOfWeek($day);
        $availability->setStartTime(new \DateTimeImmutable($startTime));
        $availability->setEndTime(new \DateTimeImmutable($endTime));

        $entityManager->persist($availability);
        $entityManager->flush();

        $this->addFlash('success', '✅ Créneau ajouté avec succès');
        return $this->redirectToRoute('provider_availabilities', ['id' => $provider->getId()]);
    }

    #[Route('/prestataire/{id}/disponibilites/{availabilityId}/supprimer', name: 'provider_delete_availability')]
    public function deleteAvailability(
        Provider $provider,
        int $availabilityId,
        EntityManagerInterface $entityManager
    ): Response {
        $availability = $entityManager->getRepository(\App\Entity\Availability::class)->find($availabilityId);

        if ($availability && $availability->getProvider() === $provider) {
            $entityManager->remove($availability);
            $entityManager->flush();
            $this->addFlash('success', '✅ Créneau supprimé');
        }

        return $this->redirectToRoute('provider_availabilities', ['id' => $provider->getId()]);
    }

    #[Route('/prestataire/{id}/portfolio', name: 'provider_portfolio')]
    public function portfolio(Provider $provider): Response
    {
        return $this->render('provider/portfolio.html.twig', [
            'provider' => $provider,
            'portfolios' => $provider->getPortfolios(),
        ]);
    }

    #[Route('/prestataire/{id}/portfolio/ajouter', name: 'provider_add_portfolio', methods: ['POST'])]
    public function addPortfolio(
        Provider $provider,
        Request $request,
        EntityManagerInterface $entityManager
    ): Response
    {
        $imageFile = $request->files->get('image');
        $description = $request->request->get('description');

        if ($imageFile) {
            $portfolio = new \App\Entity\Portfolio();
            $portfolio->setProvider($provider);
            $portfolio->setImageFile($imageFile);
            $portfolio->setDescription($description);

            $entityManager->persist($portfolio);
            $entityManager->flush();

            $this->addFlash('success', 'Photo ajoutée avec succès');
        }

        return $this->redirectToRoute('provider_portfolio', ['id' => $provider->getId()]);
    }

    #[Route('/prestataire/{id}/portfolio/{portfolioId}/supprimer', name: 'provider_delete_portfolio')]
    public function deletePortfolio(
        int $id,
        int $portfolioId,
        EntityManagerInterface $entityManager
    ): Response
    {
        $provider = $entityManager->getRepository(Provider::class)->find($id);
        $portfolio = $entityManager->getRepository(\App\Entity\Portfolio::class)->find($portfolioId);

        if (!$provider || !$portfolio || $portfolio->getProvider() !== $provider) {
            throw $this->createNotFoundException('Photo introuvable');
        }

        $entityManager->remove($portfolio);
        $entityManager->flush();

        $this->addFlash('success', 'Photo supprimée avec succès');

        return $this->redirectToRoute('provider_portfolio', ['id' => $provider->getId()]);
    }

    #[Route('/prestataire/{id}/badges', name: 'provider_badges')]
    public function badges(Provider $provider, Request $request, EntityManagerInterface $entityManager): Response
    {
        if ($request->isMethod('POST')) {
            $provider->setIsVerified($request->request->get('isVerified') === '1');
            $provider->setIsPremium($request->request->get('isPremium') === '1');
            $provider->setIsTopRated($request->request->get('isTopRated') === '1');
            $provider->setIsCertified($request->request->get('isCertified') === '1');

            $entityManager->flush();

            $this->addFlash('success', 'Badges mis à jour avec succès');

            return $this->redirectToRoute('provider_badges', ['id' => $provider->getId()]);
        }

        return $this->render('provider/badges.html.twig', [
            'provider' => $provider,
        ]);
    }
}
