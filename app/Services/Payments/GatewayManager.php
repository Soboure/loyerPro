<?php

namespace App\Services\Payments;

use App\Contracts\PaymentGateway;
use InvalidArgumentException;

class GatewayManager
{
    public function for(string $provider): PaymentGateway
    {
        if (config('payments.fake')) {
            return app(FakeGateway::class);
        }

        return match ($provider) {
            'fedapay' => app(FedaPayGateway::class),
            'kkiapay' => app(KkiaPayGateway::class),
            'saspay' => app(SasPayGateway::class), // abonnements seulement
            default => throw new InvalidArgumentException("Fournisseur de paiement inconnu : {$provider}"),
        };
    }
}
