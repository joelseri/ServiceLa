<?php

namespace App\Controller;

use App\Entity\Provider;
use App\Entity\Booking;
use App\Form\ProviderType;
use App\Repository\ProviderRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ProviderController extends AbstractController
{
    #[Route('/prestataire/{id}', name: 'provider_profile')]
    public function profile(Provider $provider): Response
    {
        $bookings = $provider->getBookings();

        // Calculer les statistiques publiques
        $totalBookings = count($bookings);
        $confirmedBookings = 0;
        $totalRevenue = 0;

        foreach ($bookings as $booking) {
            if ($booking->getStatus() === 'confirmed') {
                $confirmedBookings++;
                $totalRevenue += $booking->getPrice();
            }
        }

        // Taux de confirmation
        $confirmationRate = $totalBookings > 0 ? round(($confirmedBookings / $totalBookings) * 100) : 0;

        // Disponibilités groupées par jour
        $availabilities = $provider->getAvailabilities();
        $availabilitiesByDay = [];
        $daysInFrench = [
            'monday' => 'Lundi',
            'tuesday' => 'Mardi',
            'wednesday' => 'Mercredi',
            'thursday' => 'Jeudi',
            'friday' => 'Vendredi',
            'saturday' => 'Samedi',
            'sunday' => 'Dimanche',
        ];
        
        foreach ($availabilities as $availability) {
            if ($availability->isActive()) {
                $day = $availability->getDayOfWeek();
                if (!isset($availabilitiesByDay[$day])) {
                    $availabilitiesByDay[$day] = [];
                }
                $availabilitiesByDay[$day][] = $availability;
            }
        }

        return $this->render('provider/profile.html.twig', [
            'provider' => $provider,
            'totalBookings' => $totalBookings,
            'confirmedBookings' => $confirmedBookings,
            'confirmationRate' => $confirmationRate,
            'availabilitiesByDay' => $availabilitiesByDay,
            'daysInFrench' => $daysInFrench,
        ]);
    }

    #[Route('/provider/{id}/bookings', name: 'provider_bookings')]
    public function bookings(Provider $provider): Response
    {
        $bookings = $provider->getBookings();

        // Calculer les statistiques
        $totalBookings = count($bookings);
        $confirmedBookings = 0;
        $pendingBookings = 0;
        $rejectedBookings = 0;

        foreach ($bookings as $booking) {
            switch ($booking->getStatus()) {
                case 'confirmed':
                    $confirmedBookings++;
                    break;
                case 'pending':
                    $pendingBookings++;
                    break;
                case 'rejected':
                    $rejectedBookings++;
                    break;
            }
        }

        return $this->render('provider/bookings.html.twig', [
            'provider' => $provider,
            'bookings' => $bookings,
            'totalBookings' => $totalBookings,
            'confirmedBookings' => $confirmedBookings,
            'pendingBookings' => $pendingBookings,
            'rejectedBookings' => $rejectedBookings,
        ]);
    }

    #[Route('/provider/new', name: 'provider_new')]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $provider = new Provider();
        $form = $this->createForm(ProviderType::class, $provider);

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($provider);
            $entityManager->flush();

            $this->addFlash('success', 'Prestataire ajouté avec succès.');

            return $this->redirectToRoute('app_home');
        }

        return $this->render('provider/new.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    #[Route('/provider/{id}/edit', name: 'provider_edit')]
    public function edit(Request $request, Provider $provider, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(ProviderType::class, $provider);

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            $this->addFlash('success', 'Prestataire modifié avec succès.');

            return $this->redirectToRoute('provider_bookings', ['id' => $provider->getId()]);
        }

        return $this->render('provider/edit.html.twig', [
            'provider' => $provider,
            'form' => $form->createView(),
        ]);
    }

    #[Route('/provider/{providerId}/booking/{bookingId}/accept', name: 'provider_booking_accept')]
    public function accept(int $providerId, int $bookingId, EntityManagerInterface $entityManager): Response
    {
        $provider = $entityManager->getRepository(Provider::class)->find($providerId);
        $booking = $entityManager->getRepository(Booking::class)->find($bookingId);

        if (!$provider || !$booking) {
            throw $this->createNotFoundException('Prestataire ou réservation introuvable.');
        }

        if ($booking->getProvider() !== $provider) {
            throw $this->createAccessDeniedException('Réservation non autorisée.');
        }

        $booking->setStatus('confirmed');
        $entityManager->flush();

        $this->addFlash('success', 'Réservation acceptée.');

        return $this->redirectToRoute('provider_bookings', ['id' => $provider->getId()]);
    }

    #[Route('/provider/{providerId}/booking/{bookingId}/reject', name: 'provider_booking_reject')]
    public function reject(int $providerId, int $bookingId, EntityManagerInterface $entityManager): Response
    {
        $provider = $entityManager->getRepository(Provider::class)->find($providerId);
        $booking = $entityManager->getRepository(Booking::class)->find($bookingId);

        if (!$provider || !$booking) {
            throw $this->createNotFoundException('Prestataire ou réservation introuvable.');
        }

        if ($booking->getProvider() !== $provider) {
            throw $this->createAccessDeniedException('Réservation non autorisée.');
        }

        $booking->setStatus('rejected');
        $entityManager->flush();

        $this->addFlash('success', 'Réservation refusée.');

        return $this->redirectToRoute('provider_bookings', ['id' => $provider->getId()]);
    }
}
