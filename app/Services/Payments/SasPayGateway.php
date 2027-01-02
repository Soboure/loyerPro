<?php

namespace App\Services\Payments;

use App\Contracts\PaymentGateway;
use App\Exceptions\SasPayRefused;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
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
        $session = $this->payload($this->client($credentials)->post('/checkout-sessions/', array_filter([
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
        ])));

        if (empty($session['id']) || empty($session['checkout_url'])) {
            throw new RuntimeException('Réponse SasPay inattendue, champs reçus : '.implode(', ', array_keys($session)));
        }

        return new CheckoutResult((string) $session['id'], $session['checkout_url']);
    }

    /** Le montant n'est pas renvoyé ici : il est fixé par nous à la création de la session, le client ne peut pas le changer. */
    public function fetchStatus(GatewayCredentials $credentials, string $reference): GatewayStatus
    {
        $s = $this->payload($this->client($credentials)->get("/checkout-sessions/{$reference}/status/"));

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

        $list = $this->payload($this->client($credentials)->get('/checkout-sessions/', ['status' => 'PAID', 'page_size' => 100]));

        foreach ($list['results'] ?? $list as $session) {
            if (is_array($session) && ($session['transaction'] ?? null) === $transactionId) {
                return (string) $session['id'];
            }
        }

        return null; // rattrapé au retour du client ou par abonnements:verifier
    }

    /**
     * SasPay enveloppe ses réponses : {"success": true, "data": {…}, "code": 201}, alors que les exemples
     * de sa documentation montrent le contenu seul. On accepte les deux.
     * En cas de refus, la raison donnée par SasPay est reprise dans l'erreur, donc visible dans les logs.
     */
    private function payload(Response $response): array
    {
        $body = $response->json();

        if ($response->failed() || ! is_array($body) || ($body['success'] ?? true) === false) {
            $reason = is_array($body) ? json_encode($body['error'] ?? $body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : 'réponse illisible';

            throw new SasPayRefused("SasPay a répondu {$response->status()} : ".Str::limit($reason, 500));
        }

        return is_array($body['data'] ?? null) ? $body['data'] : $body;
    }

    private function placeholderEmail(?string $phone): string
    {
        return 'client-'.(ltrim((string) $phone, '+') ?: 'loyerpro').'@'.(parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'localhost');
    }

    private function client(GatewayCredentials $c): PendingRequest
    {
        $base = $c->sandbox ? config('payments.saspay.sandbox_url') : config('payments.saspay.live_url');

        return Http::baseUrl($base)->withToken(trim((string) $c->secretKey))->acceptJson()->timeout(10);
    }
}
