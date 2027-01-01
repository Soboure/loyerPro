<?php

namespace App\Services\Payments;

use App\Models\PaymentAccount;

/** Clés d'un compte marchand : celui d'un propriétaire (loyers) ou celui de LoyerPro (abonnements). */
final class GatewayCredentials
{
    public function __construct(
        public readonly string $provider,
        public readonly ?string $secretKey,
        public readonly ?string $publicKey,
        public readonly ?string $webhookSecret,
        public readonly bool $sandbox,
    ) {}

    public static function fromAccount(PaymentAccount $account): self
    {
        return new self($account->provider->value, $account->api_key, $account->public_key, $account->webhook_secret, (bool) $account->sandbox);
    }

    /** Compte marchand de LoyerPro (abonnements). */
    public static function platform(): self
    {
        $c = config('payments.platform');

        return new self($c['provider'], $c['api_key'], $c['public_key'], $c['webhook_secret'], (bool) $c['sandbox']);
    }
}
