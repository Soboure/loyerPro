<?php

namespace App\Enums;

/** Suivi d'un message WhatsApp, mis à jour par WhatsAppWebhookController. */
enum NotificationStatus: string
{
    case Queued = 'queued';
    case Sent = 'sent';
    case Delivered = 'delivered';
    case Read = 'read';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Queued => 'En file',
            self::Sent => 'Envoyé',
            self::Delivered => 'Reçu',
            self::Read => 'Lu',
            self::Failed => 'Échoué',
        };
    }
}
