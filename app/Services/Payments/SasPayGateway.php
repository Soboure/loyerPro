<?php

namespace App\Services\Payments;

use App\Contracts\PaymentGateway;
use App\Exceptions\SasPayRefused;
use App\Models\Subscription;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * SasPay (https://docs.saspay.me), pour encaisser les abonnements de LoyerPro.
 *
 * Deux façons de payer :
 *  - demande envoyée sur le téléphone (« Softpay »), sans quitter LoyerPro. Référence : « pay_ » + id du paiement ;
 *  - page hébergée par SasPay (« checkout session ») pour la carte et les autres pays. Référence : id de la session.
 *    Le webhook ne donne que l'id de la transaction, d'où la recherche dans webhookReference().
 *
 * Attention : sur api.saspay.me, tout est réel. Les essais se font sur sandbox-api.saspay.me.
 */
class SasPayGateway implements PaymentGateway
{
    /** Réseaux du Bénin où le client valide avec son code secret sur son téléphone. */
    public const PHONE_NETWORKS = ['mtn_bj' => 'MTN', 'moov_bj' => 'Moov', 'celtiis_bj' => 'Celtiis'];

    private const PHONE_PREFIX = 'pay_';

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

    /**
     * Envoie la demande de paiement sur le téléphone du client.
     *
     * @param  string  $attempt  identifiant unique de la tentative : si le réseau coupe, le second envoi
     *                           avec le même identifiant ne crée pas un deuxième paiement
     */
    public function requestPhonePayment(GatewayCredentials $credentials, int $amount, string $description, string $returnUrl, string $attempt, string $network, string $phone, string $customerName, ?string $customerEmail = null): CheckoutResult
    {
        [$first, $last] = array_pad(explode(' ', trim($customerName), 2), 2, '');

        $payment = $this->payload($this->client($credentials)
            ->timeout(25)
            ->withHeaders(['Idempotency-Key' => $attempt])
            ->retry(2, 1000, fn ($e) => $e instanceof ConnectionException, throw: false)
            ->post('/payments/softpay/', [
                'amount' => number_format($amount, 2, '.', ''),
                'currency' => 'XOF',
                'country' => 'BJ',
                'network' => $network,
                'description' => $description,
                'customer' => [
                    'first_name' => $first ?: 'Client',
                    'last_name' => $last ?: 'LoyerPro',
                    'email' => $customerEmail ?: $this->placeholderEmail($phone),
                    'phone' => $phone,
                ],
                'return_url' => $returnUrl,
                'fee_charge_mode' => 'DEDUCTED',
            ]));

        if (empty($payment['id'])) {
            throw new RuntimeException('Réponse SasPay inattendue, champs reçus : '.implode(', ', array_keys($payment)));
        }

        // SasPay peut exceptionnellement demander de passer par une page : checkout_url est alors rempli.
        return new CheckoutResult(self::PHONE_PREFIX.$payment['id'], ($payment['checkout_url'] ?? null) ?: null, is_string($payment['instructions'] ?? null) ? trim($payment['instructions']) ?: null : null);
    }

    /** Référence créée par SasPay (et non par un autre fournisseur utilisé auparavant) ? */
    public static function owns(?string $reference): bool
    {
        return Str::isUuid(Str::after((string) $reference, self::PHONE_PREFIX));
    }

    public static function isPhonePayment(?string $reference): bool
    {
        return str_starts_with((string) $reference, self::PHONE_PREFIX);
    }

    private function phonePaymentStatus(GatewayCredentials $credentials, string $id): GatewayStatus
    {
        $p = $this->payload($this->client($credentials)->get("/payments/{$id}/verify/"));

        return new GatewayStatus(match ($p['status'] ?? null) {
            'SUCCESS' => GatewayStatus::APPROVED,
            'FAILED', 'CANCELLED' => GatewayStatus::DECLINED,
            default => GatewayStatus::PENDING,
        }, (int) ($p['requested_amount'] ?? 0));
    }

    /** Page hébergée : le montant n'est pas renvoyé ici, il est fixé par nous à la création de la session, le client ne peut pas le changer. */
    public function fetchStatus(GatewayCredentials $credentials, string $reference): GatewayStatus
    {
        if (self::isPhonePayment($reference)) {
            return $this->phonePaymentStatus($credentials, Str::after($reference, self::PHONE_PREFIX));
        }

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

        // Paiement par téléphone : l'id annoncé est celui que nous avons gardé.
        if (Subscription::withoutGlobalScopes()->where('provider_ref', self::PHONE_PREFIX.$transactionId)->exists()) {
            return self::PHONE_PREFIX.$transactionId;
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
