<?php

namespace App\Enums;

/** État d'un bail. */
enum LeaseStatus: string
{
    case Active = 'active';
    case Ended = 'ended';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Actif',
            self::Ended => 'Terminé',
        };
    }
}
