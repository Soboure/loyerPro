<?php

namespace App\Enums;

/** État d'un paiement de loyer. Seul « confirmé » compte et donne un reçu. */
enum PaymentStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'En attente',
            self::Confirmed => 'Confirmé',
            self::Failed => 'Échoué',
        };
    }
}
