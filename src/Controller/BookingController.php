<?php

namespace App\Controller;

use App\Entity\Booking;
use App\Entity\Client;
use App\Entity\Provider;
use App\Form\BookingType;
use App\Service\MetaWhatsAppService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

class BookingController extends AbstractController
{
    #[Route('/reserver/{id}', name: 'booking_new')]
    public function new(
        Request $request,
        Provider $provider,
        EntityManagerInterface $entityManager,
        MetaWhatsAppService $whatsAppService
    ): Response
    {
        $booking = new Booking();
        $booking->setProvider($provider);
        $booking->setStatus('pending');

        // Si l'utilisateur est connecté, on utilise automatiquement son compte
        $currentUser = $this->getUser();
        
        $form = $this->createForm(BookingType::class, $booking, [
            'is_authenticated' => $currentUser !== null,
        ]);

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Si connecté, utiliser le client connecté
            if ($currentUser) {
                $client = $currentUser;
            } else {
                // Sinon, récupérer le numéro du formulaire
                $phone = $form->get('clientPhone')->getData();

                // Vérifier si le client existe
                $client = $entityManager->getRepository(Client::class)->findOneBy(['phone' => $phone]);
                if (!$client) {
                    $client = new Client();
                    $client->setPhone($phone);
                    $entityManager->persist($client);
                }
            }

            $booking->setClient($client);

            $entityManager->persist($booking);
            $entityManager->flush();

            // Envoyer notification WhatsApp au prestataire
            $sent = $whatsAppService->sendBookingNotification(
                providerPhone: $provider->getPhone(),
                clientName: 'Client #' . $client->getId(),
                serviceName: $provider->getCategory() ?? 'Service',
                date: $booking->getDate()->format('d/m/Y'),
                time: $booking->getTime()->format('H:i'),
                price: $booking->getPrice() ?? 0.0,
                bookingId: $booking->getId()
            );
            
            if ($sent) {
                if ($_ENV['APP_ENV'] === 'dev') {
                    $this->addFlash('success', '✅ WhatsApp simulé (mode dev) - Message prêt pour ' . $provider->getPhone());
                } else {
                    $this->addFlash('success', '✅ WhatsApp envoyé au prestataire');
                }
            } else {
                $this->addFlash('error', '❌ Erreur envoi WhatsApp');
            }

            return $this->redirectToRoute('booking_success', ['id' => $booking->getId()]);
        }

        // Récupérer les disponibilités du prestataire
        $availabilities = $provider->getAvailabilities();
        
        // Grouper par jour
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
            $day = $availability->getDayOfWeek();
            if (!isset($availabilitiesByDay[$day])) {
                $availabilitiesByDay[$day] = [];
            }
            $availabilitiesByDay[$day][] = $availability;
        }

        return $this->render('booking/new.html.twig', [
            'provider' => $provider,
            'form' => $form->createView(),
            'availabilitiesByDay' => $availabilitiesByDay,
            'daysInFrench' => $daysInFrench,
        ]);
    }

    #[Route('/reservation/success/{id}', name: 'booking_success')]
    public function success(Booking $booking): Response
    {
        return $this->render('booking/success.html.twig', [
            'booking' => $booking,
        ]);
    }

    #[Route('/api/available-times/{providerId}/{date}', name: 'api_available_times')]
    public function getAvailableTimes(
        int $providerId,
        string $date,
        EntityManagerInterface $entityManager
    ): JsonResponse
    {
        $provider = $entityManager->getRepository(Provider::class)->find($providerId);
        if (!$provider) {
            return new JsonResponse(['error' => 'Provider not found'], 404);
        }

        // Convertir la date en objet DateTime
        $dateObj = \DateTime::createFromFormat('Y-m-d', $date);
        if (!$dateObj) {
            return new JsonResponse(['error' => 'Invalid date format'], 400);
        }

        try {
            // Récupérer le jour de la semaine (en anglais, minuscule)
            $dayOfWeek = strtolower($dateObj->format('l'));

            // Récupérer les disponibilités du prestataire pour ce jour
            $availabilities = $provider->getAvailabilities()->filter(
                fn($a) => $a->getDayOfWeek() === $dayOfWeek && $a->isActive()
            );

            // Récupérer les réservations déjà prises pour ce jour
            // Créer les bornes de la journée
            $startOfDay = (clone $dateObj)->setTime(0, 0, 0);
            $endOfDay = (clone $dateObj)->setTime(23, 59, 59);
            
            $bookedTimes = $entityManager->getRepository(Booking::class)
                ->createQueryBuilder('b')
                ->select('b.time')
                ->where('b.provider = :provider')
                ->andWhere('b.date >= :startOfDay')
                ->andWhere('b.date <= :endOfDay')
                ->andWhere('b.status IN (:statuses)')
                ->setParameter('provider', $provider)
                ->setParameter('startOfDay', $startOfDay)
                ->setParameter('endOfDay', $endOfDay)
                ->setParameter('statuses', ['pending', 'confirmed'])
                ->getQuery()
                ->getResult();

            // Extraire les heures réservées au format H:i
            $bookedTimeStrings = array_map(
                fn($result) => $result['time']->format('H:i'),
                $bookedTimes
            );

            // Construire la liste des créneaux disponibles
            $availableSlots = [];
            foreach ($availabilities as $availability) {
                $startTime = $availability->getStartTime();
                $endTime = $availability->getEndTime();
                
                // Générer des créneaux d'1 heure
                $current = clone $startTime;
                while ($current < $endTime) {
                    $timeString = $current->format('H:i');
                    if (!in_array($timeString, $bookedTimeStrings)) {
                        $availableSlots[] = $timeString;
                    }
                    $current = $current->modify('+1 hour');
                }
            }

            return new JsonResponse([
                'availableTimes' => $availableSlots,
                'bookedTimes' => $bookedTimeStrings,
            ]);
        } catch (\Exception $e) {
            return new JsonResponse([
                'error' => $e->getMessage(),
                'availableTimes' => [],
            ], 500);
        }
    }
}
