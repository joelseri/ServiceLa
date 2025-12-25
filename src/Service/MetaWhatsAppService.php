<?php

namespace App\Service;

use Psr\Log\LoggerInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class MetaWhatsAppService
{
    private HttpClientInterface $httpClient;
    private string $accessToken;
    private string $phoneNumberId;
    private string $apiVersion;
    private LoggerInterface $logger;
    private string $environment;

    public function __construct(
        HttpClientInterface $httpClient,
        string $whatsappAccessToken,
        string $whatsappPhoneNumberId,
        string $whatsappApiVersion,
        LoggerInterface $logger,
        string $environment
    ) {
        $this->httpClient = $httpClient;
        $this->accessToken = $whatsappAccessToken;
        $this->phoneNumberId = $whatsappPhoneNumberId;
        $this->apiVersion = $whatsappApiVersion;
        $this->logger = $logger;
        $this->environment = $environment;
    }

    /**
     * Envoie une notification WhatsApp de nouvelle réservation au prestataire
     */
    public function sendBookingNotification(
        string $providerPhone,
        string $clientName,
        string $serviceName,
        string $date,
        string $time,
        float $price,
        int $bookingId
    ): bool {
        try {
            // Formater le numéro au format international
            $toNumber = $this->formatPhoneNumber($providerPhone);

            $message = "🔔 *Nouvelle réservation !*\n\n";
            $message .= "👤 Client : *{$clientName}*\n";
            $message .= "🔧 Service : *{$serviceName}*\n";
            $message .= "📅 Date : *{$date}*\n";
            $message .= "🕐 Heure : *{$time}*\n";
            $message .= "💰 Prix : *" . ($price > 0 ? "{$price} CFA" : "À négocier") . "*\n\n";
            $message .= "━━━━━━━━━━━━━━━━\n";
            $message .= "Répondez :\n";
            $message .= "✅ *1* pour Accepter\n";
            $message .= "❌ *2* pour Refuser\n\n";
            $message .= "Réservation #{$bookingId}";

            // MODE DÉVELOPPEMENT : Simuler l'envoi sans appeler l'API
            if ($this->environment === 'dev') {
                $this->logger->info('🧪 [MODE DEV] WhatsApp SIMULÉ (non envoyé)', [
                    'to' => $toNumber,
                    'provider_phone' => $providerPhone,
                    'booking_id' => $bookingId,
                    'message' => $message
                ]);
                
                // Simuler un succès
                return true;
            }

            // MODE PRODUCTION : Envoyer vraiment via l'API
            $url = "https://graph.facebook.com/{$this->apiVersion}/{$this->phoneNumberId}/messages";
            
            $this->logger->info('Envoi WhatsApp Meta API', [
                'url' => $url,
                'to' => $toNumber,
                'booking_id' => $bookingId
            ]);

            $response = $this->httpClient->request('POST', $url, [
                'headers' => [
                    'Authorization' => 'Bearer ' . $this->accessToken,
                    'Content-Type' => 'application/json',
                ],
                'json' => [
                    'messaging_product' => 'whatsapp',
                    'to' => $toNumber,
                    'type' => 'text',
                    'text' => [
                        'body' => $message
                    ]
                ]
            ]);

            $statusCode = $response->getStatusCode();
            $responseBody = $response->getContent(false);
            
            $this->logger->info('Réponse Meta API', [
                'status' => $statusCode,
                'body' => $responseBody
            ]);

            if ($statusCode === 200) {
                $this->logger->info('WhatsApp envoyé avec succès', [
                    'booking_id' => $bookingId,
                    'to' => $toNumber
                ]);
                return true;
            }

            $this->logger->error('Erreur envoi WhatsApp', [
                'status_code' => $statusCode,
                'response' => $response->getContent(false)
            ]);

            return false;
        } catch (\Exception $e) {
            $this->logger->error('Erreur envoi WhatsApp', [
                'error' => $e->getMessage(),
                'booking_id' => $bookingId
            ]);

            return false;
        }
    }

    /**
     * Envoie une confirmation au client
     */
    public function sendBookingConfirmation(
        string $clientPhone,
        string $providerName,
        string $status
    ): bool {
        try {
            $toNumber = $this->formatPhoneNumber($clientPhone);

            if ($status === 'confirmed') {
                $message = "✅ *Réservation confirmée !*\n\n";
                $message .= "Le prestataire *{$providerName}* a accepté votre demande.\n";
                $message .= "Vous serez contacté prochainement.";
            } else {
                $message = "❌ *Réservation refusée*\n\n";
                $message .= "Le prestataire *{$providerName}* n'est pas disponible.\n";
                $message .= "Essayez un autre prestataire sur Service Là.";
            }

            $url = "https://graph.facebook.com/{$this->apiVersion}/{$this->phoneNumberId}/messages";

            $response = $this->httpClient->request('POST', $url, [
                'headers' => [
                    'Authorization' => 'Bearer ' . $this->accessToken,
                    'Content-Type' => 'application/json',
                ],
                'json' => [
                    'messaging_product' => 'whatsapp',
                    'to' => $toNumber,
                    'type' => 'text',
                    'text' => [
                        'body' => $message
                    ]
                ]
            ]);

            return $response->getStatusCode() === 200;
        } catch (\Exception $e) {
            $this->logger->error('Erreur confirmation WhatsApp client', [
                'error' => $e->getMessage()
            ]);

            return false;
        }
    }

    /**
     * Formate le numéro de téléphone au format international (sans "whatsapp:")
     */
    private function formatPhoneNumber(string $phone): string
    {
        // Nettoyer le numéro
        $phone = preg_replace('/[^0-9+]/', '', $phone);
        
        // Log du numéro avant formatage
        $this->logger->info('Formatage numéro WhatsApp', [
            'original' => $phone
        ]);

        // Si le numéro commence par 0, remplacer par +225 (indicatif Côte d'Ivoire)
        if (str_starts_with($phone, '0')) {
            $phone = '225' . substr($phone, 1);
        }

        // Enlever le + si présent (Meta n'en veut pas)
        $phone = ltrim($phone, '+');
        
        $this->logger->info('Numéro formaté pour Meta', [
            'formatted' => $phone
        ]);

        return $phone;
    }
}
