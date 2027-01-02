<?php

namespace App\Services\Payments;

/** Réponse d'un fournisseur à l'ouverture d'un paiement. */
final class CheckoutResult
{
    public function __construct(
        public readonly string $reference, // identifiant de transaction chez le fournisseur
        public readonly ?string $url,      // page de paiement hébergée (null si widget JS ou demande envoyée sur le téléphone)
        public readonly ?string $instructions = null, // consigne du réseau à montrer au client
    ) {}
}
