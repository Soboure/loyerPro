<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case MomoLink = 'momo_link';
    case MomoDirect = 'momo_direct';
    case Cash = 'cash';

    public function label(): string
    {
        return match ($this) {
            self::MomoLink => 'Lien Mobile Money',
            self::MomoDirect => 'MoMo direct',
            self::Cash => 'Espèces',
        };
    }
}
