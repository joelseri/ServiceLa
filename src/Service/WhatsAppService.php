<?php

namespace App\Service;

use Twilio\Rest\Client;
use Psr\Log\LoggerInterface;

class WhatsAppService
{
    private Client $twilioClient;
    private string $fromNumber;
    private LoggerInterface $logger;

    public function __construct(
        string $twilioAccountSid,
        string $twilioAuthToken,
        string $twilioWhatsappFrom,
        LoggerInterface $logger
    ) {
        $this->twilioClient = new Client($twilioAccountSid, $twilioAuthToken);
        $this->fromNumber = $twilioWhatsappFrom;
        $this->logger = $logger;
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
            // Formater le numéro au format WhatsApp
            $toNumber = $this->formatPhoneNumber($providerPhone);

            $message = "🔔 *Nouvelle réservation !*\n\n";
            $message .= "👤 Client : *{$clientName}*\n";
            $message .= "🔧 Service : *{$serviceName}*\n";
            $message .= "📅 Date : *{$date}*\n";
            $message .= "🕐 Heure : *{$time}*\n";
            $message .= "💰 Prix : *{$price} CFA*\n\n";
            $message .= "━━━━━━━━━━━━━━━━\n";
            $message .= "Répondez :\n";
            $message .= "✅ *1* pour Accepter\n";
            $message .= "❌ *2* pour Refuser\n\n";
            $message .= "Réservation #{$bookingId}";

            $this->twilioClient->messages->create(
                $toNumber,
                [
                    'from' => $this->fromNumber,
                    'body' => $message
                ]
            );

            $this->logger->info('WhatsApp envoyé avec succès', [
                'booking_id' => $bookingId,
                'to' => $toNumber
            ]);

            return true;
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

            $this->twilioClient->messages->create(
                $toNumber,
                [
                    'from' => $this->fromNumber,
                    'body' => $message
                ]
            );

            return true;
        } catch (\Exception $e) {
            $this->logger->error('Erreur confirmation WhatsApp client', [
                'error' => $e->getMessage()
            ]);

            return false;
        }
    }

    /**
     * Formate le numéro de téléphone au format WhatsApp
     */
    private function formatPhoneNumber(string $phone): string
    {
        // Nettoyer le numéro
        $phone = preg_replace('/[^0-9+]/', '', $phone);

        // Si le numéro commence par 0, remplacer par +225 (indicatif Côte d'Ivoire)
        if (str_starts_with($phone, '0')) {
            $phone = '+225' . substr($phone, 1);
        }

        // Ajouter le préfixe WhatsApp
        if (!str_starts_with($phone, 'whatsapp:')) {
            $phone = 'whatsapp:' . $phone;
        }

        return $phone;
    }
}
