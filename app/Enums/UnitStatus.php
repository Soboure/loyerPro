<?php

namespace App\Enums;

/** Logement libre ou occupé : suit les baux (LeaseManager), ne se saisit pas à la main. */
enum UnitStatus: string
{
    case Free = 'free';
    case Occupied = 'occupied';

    public function label(): string
    {
        return match ($this) {
            self::Free => 'Libre',
            self::Occupied => 'Occupé',
        };
    }
}
