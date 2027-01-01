<?php

namespace App\Services\Payments;

use App\Contracts\PaymentGateway;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Passerelle simulée pour le développement (PAYMENTS_FAKE=true) :
 * une page locale permet de « payer » ou « refuser », puis appelle notre webhook
 * exactement comme le ferait FedaPay. Aucune clé, aucun argent réel.
 */
class FakeGateway implements PaymentGateway
{
    public function createCheckout(GatewayCredentials $credentials, int $amount, string $description, string $returnUrl, array $metadata, ?string $customerPhone = null, ?string $customerName = null, ?string $customerEmail = null): CheckoutResult
    {
        $reference = 'fake_'.Str::lower(Str::ulid());

        Cache::put("fake-gateway:{$reference}", [
            'status' => GatewayStatus::PENDING,
            'amount' => $amount,
            'description' => $description,
            'return_url' => $returnUrl,
            'metadata' => $metadata,
        ], now()->addDay());

        return new CheckoutResult($reference, route('fake-gateway.show', $reference));
    }

    public function fetchStatus(GatewayCredentials $credentials, string $reference): GatewayStatus
    {
        $t = Cache::get("fake-gateway:{$reference}");

        return new GatewayStatus($t['status'] ?? GatewayStatus::DECLINED, (int) ($t['amount'] ?? 0));
    }

    public function verifyWebhook(GatewayCredentials $credentials, Request $request): bool
    {
        return hash_equals(self::signature((string) $request->input('reference')), (string) $request->header('X-Fake-Signature'));
    }

    public function webhookReference(GatewayCredentials $credentials, Request $request): ?string
    {
        return $request->input('reference');
    }

    public static function signature(string $reference): string
    {
        return hash_hmac('sha256', $reference, config('app.key'));
    }
}
