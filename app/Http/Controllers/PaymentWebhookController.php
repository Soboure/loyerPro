<?php

namespace App\Http\Controllers;

use App\Models\PaymentAccount;
use App\Services\Payments\GatewayCredentials;
use App\Services\Payments\GatewayManager;
use App\Services\Rent\PaymentRecorder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * POST /webhooks/paiements/{provider}/{account}
 * 1. signature vérifiée avec le secret du compte du propriétaire ;
 * 2. statut relu chez le fournisseur (jamais sur la seule foi du webhook) ;
 * 3. enregistrement idempotent sur provider_ref, puis quittance et notifications.
 */
class PaymentWebhookController extends Controller
{
    public function __invoke(Request $request, string $provider, int $account, GatewayManager $gateways, PaymentRecorder $recorder): JsonResponse
    {
        $paymentAccount = PaymentAccount::withoutGlobalScopes()->where('provider', $provider)->findOrFail($account);
        $credentials = GatewayCredentials::fromAccount($paymentAccount);
        $gateway = $gateways->for($provider);

        if (! $gateway->verifyWebhook($credentials, $request)) {
            Log::warning("Webhook {$provider} rejeté : signature invalide", ['account' => $account]);

            return response()->json(['error' => 'invalid signature'], 401);
        }

        $reference = $gateway->webhookReference($credentials, $request);
        if (! $reference) {
            return response()->json(['ignored' => true]);
        }

        $status = $gateway->fetchStatus($credentials, $reference);
        $payment = $recorder->settleGatewayPayment($paymentAccount, $reference, $status);

        return response()->json(['ok' => true, 'settled' => (bool) $payment]);
    }
}
