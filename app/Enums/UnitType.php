<?php

namespace App\Enums;

/** Type de logement. */
enum UnitType: string
{
    case EntrerCoucher = 'entrer_coucher';
    case ChambreSalon = 'chambre_salon';
    case Appartement = 'appartement';
    case Boutique = 'boutique';

    public function label(): string
    {
        return match ($this) {
            self::EntrerCoucher => 'Entrer-coucher',
            self::ChambreSalon => 'Chambre-salon',
            self::Appartement => 'Appartement',
            self::Boutique => 'Boutique',
        };
    }
}
