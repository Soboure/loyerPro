<?php

namespace App\Services\Payments;

use App\Contracts\PaymentGateway;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * FedaPay (API REST v1). Points à revalider avec la documentation officielle
 * avant la mise en production : format exact de l'en-tête de signature.
 */
class FedaPayGateway implements PaymentGateway
{
    public function createCheckout(GatewayCredentials $credentials, int $amount, string $description, string $returnUrl, array $metadata, ?string $customerPhone = null, ?string $customerName = null, ?string $customerEmail = null): CheckoutResult
    {
        $http = $this->client($credentials);

        $transaction = $http->post('/transactions', [
            'description' => $description,
            'amount' => $amount,
            'currency' => ['iso' => 'XOF'],
            'callback_url' => $returnUrl,
            'custom_metadata' => $metadata,
        ])->throw()->json('v1/transaction') ?? throw new RuntimeException('Réponse FedaPay inattendue.');

        $token = $http->post("/transactions/{$transaction['id']}/token")->throw()->json();

        return new CheckoutResult((string) $transaction['id'], $token['url'] ?? null);
    }

    public function fetchStatus(GatewayCredentials $credentials, string $reference): GatewayStatus
    {
        $t = $this->client($credentials)->get("/transactions/{$reference}")->throw()->json('v1/transaction');

        $status = match ($t['status'] ?? null) {
            'approved', 'transferred' => GatewayStatus::APPROVED,
            'pending' => GatewayStatus::PENDING,
            default => GatewayStatus::DECLINED,
        };

        return new GatewayStatus($status, (int) ($t['amount'] ?? 0));
    }

    /**
     * En-tête « X-FEDAPAY-SIGNATURE: t=<timestamp>,s=<hmac> » où
     * hmac = HMAC-SHA256("<timestamp>.<corps brut>", secret du webhook).
     */
    public function verifyWebhook(GatewayCredentials $credentials, Request $request): bool
    {
        $header = (string) $request->header('X-FEDAPAY-SIGNATURE');
        if (! $credentials->webhookSecret || ! preg_match('/t=(\d+),s=([a-f0-9]+)/', $header, $m)) {
            return false;
        }

        if (abs(time() - (int) $m[1]) > 300) {
            return false; // rejoue trop ancien
        }

        $expected = hash_hmac('sha256', $m[1].'.'.$request->getContent(), $credentials->webhookSecret);

        return hash_equals($expected, $m[2]);
    }

    public function webhookReference(GatewayCredentials $credentials, Request $request): ?string
    {
        $id = $request->input('entity.id');

        return $id ? (string) $id : null;
    }

    private function client(GatewayCredentials $c)
    {
        $base = $c->sandbox ? config('payments.fedapay.sandbox_url') : config('payments.fedapay.live_url');

        return Http::baseUrl($base)->withToken((string) $c->secretKey)->acceptJson()->timeout(20);
    }
}
