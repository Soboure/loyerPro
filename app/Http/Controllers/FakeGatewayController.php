<?php

namespace App\Http\Controllers;

use App\Models\PaymentAccount;
use App\Services\Billing\SubscriptionManager;
use App\Services\Payments\FakeGateway;
use App\Services\Payments\GatewayCredentials;
use App\Services\Payments\GatewayStatus;
use App\Services\Rent\PaymentRecorder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * Page de paiement simulée (développement uniquement, PAYMENTS_FAKE=true).
 */
class FakeGatewayController extends Controller
{
    public function show(string $reference)
    {
        $t = Cache::get("fake-gateway:{$reference}") ?? abort(404);

        return view('fake-gateway', ['reference' => $reference, 'transaction' => $t]);
    }

    public function complete(Request $request, string $reference)
    {
        $t = Cache::get("fake-gateway:{$reference}") ?? abort(404);
        $t['status'] = $request->boolean('approve') ? GatewayStatus::APPROVED : GatewayStatus::DECLINED;
        Cache::put("fake-gateway:{$reference}", $t, now()->addDay());

        // Comme un webhook réel : statut relu chez la « passerelle », puis règlement idempotent.
        $status = app(FakeGateway::class)->fetchStatus(GatewayCredentials::platform(), $reference);
        if (! empty($t['metadata']['subscription_id'])) {
            app(SubscriptionManager::class)->settle($reference, $status);
        } else {
            $account = PaymentAccount::withoutGlobalScopes()->findOrFail($t['metadata']['payment_account_id'] ?? null);
            app(PaymentRecorder::class)->settleGatewayPayment($account, $reference, $status);
        }

        return redirect()->away($t['return_url']);
    }
}
