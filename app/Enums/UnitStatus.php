<?php

namespace App\Enums;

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
