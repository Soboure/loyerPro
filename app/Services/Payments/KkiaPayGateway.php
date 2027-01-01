<?php

namespace App\Services\Payments;

use App\Contracts\PaymentGateway;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * KKiaPay. Le paiement se fait dans le widget JavaScript (clé publique) sur notre page :
 * pas d'URL hébergée. La référence locale est générée ici, puis remplacée par l'identifiant
 * de transaction KKiaPay renvoyé par le widget / le webhook. Points à revalider avec la
 * documentation officielle avant la production (en-têtes et route de vérification).
 */
class KkiaPayGateway implements PaymentGateway
{
    public function createCheckout(GatewayCredentials $credentials, int $amount, string $description, string $returnUrl, array $metadata, ?string $customerPhone = null, ?string $customerName = null, ?string $customerEmail = null): CheckoutResult
    {
        return new CheckoutResult('kkp_'.Str::ulid(), null);
    }

    public function fetchStatus(GatewayCredentials $credentials, string $reference): GatewayStatus
    {
        $base = $credentials->sandbox ? config('payments.kkiapay.sandbox_url') : config('payments.kkiapay.live_url');

        $t = Http::baseUrl($base)->acceptJson()->timeout(20)->withHeaders([
            'x-api-key' => (string) $credentials->publicKey,
            'x-private-key' => (string) $credentials->secretKey,
            'x-secret-key' => (string) $credentials->webhookSecret,
        ])->post('/api/v1/transactions/status', ['transactionId' => $reference])->throw()->json();

        $status = match (strtoupper((string) ($t['status'] ?? ''))) {
            'SUCCESS' => GatewayStatus::APPROVED,
            'PENDING' => GatewayStatus::PENDING,
            default => GatewayStatus::DECLINED,
        };

        return new GatewayStatus($status, (int) ($t['amount'] ?? 0));
    }

    public function verifyWebhook(GatewayCredentials $credentials, Request $request): bool
    {
        $sent = (string) $request->header('x-kkiapay-secret');

        return $credentials->webhookSecret !== null && $sent !== '' && hash_equals($credentials->webhookSecret, $sent);
    }

    public function webhookReference(GatewayCredentials $credentials, Request $request): ?string
    {
        return $request->input('transactionId');
    }
}
