<?php

namespace App\Enums;

/** Type de bien. */
enum PropertyType: string
{
    case Maison = 'maison';
    case Immeuble = 'immeuble';
    case Boutiques = 'boutiques';

    public function label(): string
    {
        return match ($this) {
            self::Maison => 'Maison',
            self::Immeuble => 'Immeuble',
            self::Boutiques => 'Boutiques',
        };
    }
}
