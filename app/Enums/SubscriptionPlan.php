<?php

namespace App\Enums;

enum SubscriptionPlan: string
{
    case Decouverte = 'decouverte';
    case Essentiel = 'essentiel';
    case Pro = 'pro';
    case Premium = 'premium';

    public function label(): string
    {
        return match ($this) {
            self::Decouverte => 'Découverte',
            self::Essentiel => 'Essentiel',
            self::Pro => 'Pro',
            self::Premium => 'Premium',
        };
    }
}
