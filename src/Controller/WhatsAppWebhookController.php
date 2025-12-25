<?php

namespace App\Controller;

use App\Entity\Booking;
use App\Service\MetaWhatsAppService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class WhatsAppWebhookController extends AbstractController
{
    #[Route('/webhook/whatsapp', name: 'whatsapp_webhook', methods: ['POST', 'GET'])]
    public function handleIncomingMessage(
        Request $request,
        EntityManagerInterface $entityManager,
        MetaWhatsAppService $whatsAppService
    ): Response {
        // Vérification webhook Meta (GET)
        if ($request->getMethod() === 'GET') {
            $mode = $request->query->get('hub_mode');
            $token = $request->query->get('hub_verify_token');
            $challenge = $request->query->get('hub_challenge');

            if ($mode === 'subscribe' && $token === 'SERVICE_LA_WEBHOOK_TOKEN') {
                return new Response($challenge, 200);
            }
            return new Response('Forbidden', 403);
        }

        // Récupérer les données du webhook Meta
        $data = json_decode($request->getContent(), true);
        
        if (!isset($data['entry'][0]['changes'][0]['value']['messages'][0])) {
            return new Response('No message', 200);
        }

        $message = $data['entry'][0]['changes'][0]['value']['messages'][0];
        $body = $message['text']['body'] ?? ''; // Le message reçu (ex: "1" ou "2")
        $from = $message['from']; // Numéro WhatsApp de l'expéditeur

        // Convertir au format local si nécessaire
        $phoneNumber = $from;
        if (str_starts_with($phoneNumber, '225')) {
            $phoneNumber = '0' . substr($phoneNumber, 3);
        }

        // Nettoyer le message
        $response = trim($body);

        // Chercher les réservations en attente pour ce prestataire
        $provider = $entityManager->getRepository(\App\Entity\Provider::class)
            ->findOneBy(['phone' => $phoneNumber]);

        if (!$provider) {
            return new Response('Prestataire non trouvé', 404);
        }

        // Chercher la dernière réservation en attente
        $booking = $entityManager->getRepository(Booking::class)
            ->findOneBy(
                ['provider' => $provider, 'status' => 'pending'],
                ['createdAt' => 'DESC']
            );

        if (!$booking) {
            return new Response('Aucune réservation en attente', 404);
        }

        // Traiter la réponse
        if ($response === '1') {
            // Accepter la réservation
            $booking->setStatus('confirmed');
            $entityManager->flush();

            // Envoyer confirmation au client
            $whatsAppService->sendBookingConfirmation(
                clientPhone: $booking->getClient()->getPhone(),
                providerName: $provider->getName(),
                status: 'confirmed'
            );

            return new Response('Réservation acceptée', 200);
        } elseif ($response === '2') {
            // Refuser la réservation
            $booking->setStatus('rejected');
            $entityManager->flush();

            // Envoyer notification au client
            $whatsAppService->sendBookingConfirmation(
                clientPhone: $booking->getClient()->getPhone(),
                providerName: $provider->getName(),
                status: 'rejected'
            );

            return new Response('Réservation refusée', 200);
        }

        return new Response('Commande non reconnue', 400);
    }
}
