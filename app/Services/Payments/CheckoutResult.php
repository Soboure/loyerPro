<?php

namespace App\Services\Payments;

final class CheckoutResult
{
    public function __construct(
        public readonly string $reference, // identifiant de transaction chez le fournisseur
        public readonly ?string $url,      // page de paiement hébergée (null si widget JS)
    ) {}
}
