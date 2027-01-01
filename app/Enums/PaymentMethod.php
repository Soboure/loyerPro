<?php

namespace App\Enums;

/** Façon dont le locataire a payé. « Lien » = paiement en ligne FedaPay / KKiaPay ; « direct » = envoi sur le numéro du propriétaire. */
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
