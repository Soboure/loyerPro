<?php

namespace App\Enums;

/** Messages WhatsApp envoyés par LoyerPro. Textes : config/whatsapp.php ; envoi : RentMessages. */
enum NotificationKind: string
{
    case Welcome = 'welcome';
    case ReminderJMinus3 = 'reminder_j_minus_3';
    case ReminderJ = 'reminder_j';
    case ReminderJPlus3 = 'reminder_j_plus_3';
    case ReminderJPlus7 = 'reminder_j_plus_7';
    case Receipt = 'receipt';
    case PaymentOwner = 'payment_owner';
    case MonthlySummary = 'monthly_summary';

    public function label(): string
    {
        return match ($this) {
            self::Welcome => 'Bienvenue',
            self::ReminderJMinus3 => 'Rappel J-3',
            self::ReminderJ => 'Rappel J',
            self::ReminderJPlus3 => 'Relance J+3',
            self::ReminderJPlus7 => 'Relance J+7',
            self::Receipt => 'Reçu',
            self::PaymentOwner => 'Paiement reçu (propriétaire)',
            self::MonthlySummary => 'Résumé mensuel',
        };
    }
}
