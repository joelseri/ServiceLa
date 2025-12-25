<?php

namespace App\Controller;

use App\Entity\Client;
use App\Entity\Rating;
use App\Form\RatingType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ClientDashboardController extends AbstractController
{
    #[Route('/client/dashboard', name: 'client_dashboard')]
    public function dashboard(): Response
    {
        // Récupérer le client connecté
        $client = $this->getUser();
        
        if (!$client) {
            return $this->redirectToRoute('app_login');
        }

        // Récupérer toutes les réservations du client
        $bookings = $client->getBookings();

        // Statistiques
        $stats = [
            'total' => $bookings->count(),
            'pending' => $bookings->filter(fn($b) => $b->getStatus() === 'pending')->count(),
            'confirmed' => $bookings->filter(fn($b) => $b->getStatus() === 'confirmed')->count(),
            'rejected' => $bookings->filter(fn($b) => $b->getStatus() === 'rejected')->count(),
        ];

        return $this->render('client/dashboard.html.twig', [
            'client' => $client,
            'bookings' => $bookings,
            'stats' => $stats,
        ]);
    }

    #[Route('/client/booking/{id}/rate', name: 'client_rate_booking')]
    public function rateBooking(
        int $id,
        Request $request,
        EntityManagerInterface $em
    ): Response {
        $client = $this->getUser();
        
        if (!$client) {
            return $this->redirectToRoute('app_login');
        }

        // Récupérer la réservation
        $booking = $em->getRepository(\App\Entity\Booking::class)->find($id);

        if (!$booking) {
            throw $this->createNotFoundException('Réservation introuvable');
        }

        // Vérifier que la réservation appartient au client
        if ($booking->getClient() !== $client) {
            throw $this->createAccessDeniedException('Vous n\'avez pas accès à cette réservation');
        }

        // Vérifier que la réservation est confirmée
        if ($booking->getStatus() !== 'confirmed') {
            $this->addFlash('error', 'Vous ne pouvez noter que les réservations confirmées');
            return $this->redirectToRoute('client_dashboard');
        }

        // Vérifier qu'il n'y a pas déjà d'avis
        if ($booking->getRating()) {
            $this->addFlash('info', 'Vous avez déjà noté ce prestataire');
            return $this->redirectToRoute('client_dashboard');
        }

        $rating = new Rating();
        $form = $this->createForm(RatingType::class, $rating);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $rating->setProvider($booking->getProvider());
            $rating->setClient($client);
            $rating->setBooking($booking);

            $em->persist($rating);
            
            // Recalculer la note moyenne du prestataire
            $this->updateProviderRating($booking->getProvider(), $em);
            
            $em->flush();

            $this->addFlash('success', 'Merci pour votre avis !');
            return $this->redirectToRoute('client_dashboard');
        }

        return $this->render('client/rate_booking.html.twig', [
            'booking' => $booking,
            'form' => $form,
        ]);
    }

    private function updateProviderRating(\App\Entity\Provider $provider, EntityManagerInterface $em): void
    {
        $ratings = $provider->getRatings();
        
        if ($ratings->count() === 0) {
            $provider->setRatingAverage(null);
        } else {
            $total = 0;
            foreach ($ratings as $rating) {
                $total += $rating->getScore();
            }
            $average = $total / $ratings->count();
            $provider->setRatingAverage(round($average, 1));
        }
        
        $em->persist($provider);
    }
}
