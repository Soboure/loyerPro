<?php

namespace App\Enums;

/** Moyens d'encaissement qu'un propriétaire peut configurer. */
enum PaymentProvider: string
{
    case Fedapay = 'fedapay';
    case Kkiapay = 'kkiapay';
    case MomoDirect = 'momo_direct';

    public function label(): string
    {
        return match ($this) {
            self::Fedapay => 'FedaPay',
            self::Kkiapay => 'KKiaPay',
            self::MomoDirect => 'MoMo direct',
        };
    }
}
