<?php

namespace App\Enums;

/** État d'une échéance (le loyer d'un mois). */
enum DueStatus: string
{
    case Upcoming = 'upcoming';
    case Partial = 'partial';
    case Paid = 'paid';
    case Overdue = 'overdue';

    public function label(): string
    {
        return match ($this) {
            self::Upcoming => 'À venir',
            self::Partial => 'Partiel',
            self::Paid => 'Payé',
            self::Overdue => 'En retard',
        };
    }
}
