<?php

namespace App\Http\Controllers;

use App\Services\Billing\SubscriptionManager;
use App\Services\Payments\GatewayCredentials;
use App\Services\Payments\GatewayManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/** Webhook du compte marchand LoyerPro (paiement des abonnements). */
class PlatformWebhookController extends Controller
{
    public function __invoke(Request $request, GatewayManager $gateways, SubscriptionManager $subscriptions): JsonResponse
    {
        $credentials = GatewayCredentials::platform();
        $gateway = $gateways->for($credentials->provider);

        if (! $gateway->verifyWebhook($credentials, $request)) {
            // À l'ajout de l'adresse, le fournisseur la teste avant de nous avoir donné le secret, et la refuse
            // si elle répond par une erreur. On répond donc 200, mais sans rien lire ni activer.
            if (! $credentials->webhookSecret || ! $this->announcesPayment($request)) {
                Log::info('Webhook abonnement ignoré : requête d\'essai, ou secret non configuré');

                return response()->json(['ignored' => true]);
            }

            Log::warning('Webhook abonnement rejeté : signature invalide');

            return response()->json(['error' => 'invalid signature'], 401);
        }

        $reference = $gateway->webhookReference($credentials, $request);
        if (! $reference) {
            return response()->json(['ignored' => true]);
        }

        $subscription = $subscriptions->settle($reference, $gateway->fetchStatus($credentials, $reference));

        return response()->json(['ok' => true, 'settled' => (bool) $subscription]);
    }

    /** Le corps cite-t-il une transaction (SasPay, FedaPay, KKiaPay ou passerelle simulée) ? */
    private function announcesPayment(Request $request): bool
    {
        return $request->anyFilled(['data.id', 'entity.id', 'transactionId', 'reference']);
    }
}
