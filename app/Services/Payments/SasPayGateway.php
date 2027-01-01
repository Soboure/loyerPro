<?php

namespace App\Services\Payments;

use App\Contracts\PaymentGateway;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * SasPay (https://docs.saspay.me), pour encaisser les abonnements de LoyerPro.
 *
 * Le client paie sur la page hébergée par SasPay (« checkout session »). Notre référence est
 * l'identifiant de cette session ; le webhook, lui, ne donne que l'identifiant de la transaction,
 * d'où la recherche dans webhookReference().
 *
 * Attention : sur api.saspay.me, tout est réel. Les essais se font sur sandbox-api.saspay.me.
 */
class SasPayGateway implements PaymentGateway
{
    /** Pays en FCFA (XOF) servis par SasPay : présélectionnés sur la page de paiement. */
    private const COUNTRIES = ['229' => 'BJ', '226' => 'BF', '225' => 'CI', '223' => 'ML', '227' => 'NE', '221' => 'SN', '228' => 'TG'];

    public function createCheckout(GatewayCredentials $credentials, int $amount, string $description, string $returnUrl, array $metadata, ?string $customerPhone = null, ?string $customerName = null, ?string $customerEmail = null): CheckoutResult
    {
        $session = $this->client($credentials)->post('/checkout-sessions/', array_filter([
            'amount' => number_format($amount, 2, '.', ''),
            'currency' => 'XOF',
            'description' => $description,
            // Nom et e-mail sont obligatoires chez SasPay, mais nos clients s'inscrivent sans e-mail.
            'customer_name' => $customerName ?: 'Client LoyerPro',
            'customer_email' => $customerEmail ?: $this->placeholderEmail($customerPhone),
            'customer_phone' => $customerPhone,
            'country' => self::COUNTRIES[substr((string) $customerPhone, 1, 3)] ?? null,
            'return_url' => $returnUrl,
            'metadata' => $metadata,
            // Le client paie le prix affiché. Ignoré par SasPay si l'option n'est pas ouverte sur le compte.
            'fee_charge_mode' => 'DEDUCTED',
            'expires_at' => now()->addDay()->toIso8601String(),
        ]))->throw()->json();

        if (empty($session['id']) || empty($session['checkout_url'])) {
            throw new RuntimeException('Réponse SasPay inattendue.');
        }

        return new CheckoutResult((string) $session['id'], $session['checkout_url']);
    }

    /** Le montant n'est pas renvoyé ici : il est fixé par nous à la création de la session, le client ne peut pas le changer. */
    public function fetchStatus(GatewayCredentials $credentials, string $reference): GatewayStatus
    {
        $s = $this->client($credentials)->get("/checkout-sessions/{$reference}/status/")->throw()->json();

        $session = $s['status'] ?? null;
        $transaction = $s['transaction_status'] ?? null;

        // Un paiement refusé laisse la session ouverte : le client peut réessayer sur la même page.
        $status = match (true) {
            $session === 'PAID', $transaction === 'SUCCESS' => GatewayStatus::APPROVED,
            in_array($session, ['EXPIRED', 'CANCELLED'], true) && $transaction !== 'PENDING' => GatewayStatus::DECLINED,
            default => GatewayStatus::PENDING,
        };

        return new GatewayStatus($status, 0);
    }

    /** X-Webhook-Signature = HMAC-SHA256("<X-Webhook-Timestamp>.<corps brut>", secret), en hexadécimal. */
    public function verifyWebhook(GatewayCredentials $credentials, Request $request): bool
    {
        $timestamp = (string) $request->header('X-Webhook-Timestamp');
        if (! $credentials->webhookSecret || ! ctype_digit($timestamp) || abs(time() - (int) $timestamp) > 300) {
            return false;
        }

        $expected = hash_hmac('sha256', $timestamp.'.'.$request->getContent(), $credentials->webhookSecret);

        return hash_equals($expected, (string) $request->header('X-Webhook-Signature'));
    }

    /** Retrouve la session payée par la transaction annoncée. Null pour les autres événements (webhook.test…). */
    public function webhookReference(GatewayCredentials $credentials, Request $request): ?string
    {
        $transactionId = $request->input('data.id');
        if ($request->input('event') !== 'transaction.success' || ! is_string($transactionId) || $transactionId === '') {
            return null;
        }

        $sessions = $this->client($credentials)
            ->get('/checkout-sessions/', ['status' => 'PAID', 'page_size' => 100])
            ->throw()->json('results') ?? [];

        foreach ($sessions as $session) {
            if (($session['transaction'] ?? null) === $transactionId) {
                return (string) $session['id'];
            }
        }

        return null; // rattrapé au retour du client ou par abonnements:verifier
    }

    private function placeholderEmail(?string $phone): string
    {
        return 'client-'.(ltrim((string) $phone, '+') ?: 'loyerpro').'@'.(parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'localhost');
    }

    private function client(GatewayCredentials $c): PendingRequest
    {
        $base = $c->sandbox ? config('payments.saspay.sandbox_url') : config('payments.saspay.live_url');

        return Http::baseUrl($base)->withToken((string) $c->secretKey)->acceptJson()->timeout(10);
    }
}
