<?php

namespace App\Services\Billing;

use App\Enums\BillingCycle;
use App\Enums\SubscriptionPlan;
use App\Enums\SubscriptionStatus;
use App\Models\AuditLog;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Payments\GatewayCredentials;
use App\Services\Payments\GatewayManager;
use App\Services\Payments\GatewayStatus;
use App\Services\Payments\SasPayGateway;
use Illuminate\Http\Client\HttpClientException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Abonnements payés en Mobile Money sur le compte marchand de LoyerPro (SasPay, FedaPay ou KKiaPay).
 */
class SubscriptionManager
{
    public function __construct(private GatewayManager $gateways) {}

    /** Le client peut-il payer depuis LoyerPro, en validant sur son téléphone ? (SasPay seulement) */
    public static function paysByPhone(): bool
    {
        return ! config('payments.fake') && GatewayCredentials::platform()->provider === 'saspay';
    }

    /**
     * Envoie la demande de paiement sur le téléphone du client.
     *
     * @return string adresse où l'envoyer ensuite : notre page d'attente (ou, rarement, une page du réseau)
     */
    public function payByPhone(User $owner, SubscriptionPlan $plan, BillingCycle $cycle, string $network, string $phone): string
    {
        $subscription = $this->createPending($owner, $plan, $cycle);
        $url = self::returnUrl($subscription);

        $payment = app(SasPayGateway::class)->requestPhonePayment(
            GatewayCredentials::platform(), $subscription->amount, "LoyerPro {$plan->label()} · {$cycle->label()}",
            $url, (string) Str::uuid(), $network, $phone, $owner->name, $owner->email,
        );

        $subscription->update(['provider_ref' => $payment->reference]);
        if ($payment->instructions) {
            Cache::put("subscription-instructions:{$subscription->id}", $payment->instructions, now()->addHour());
        }

        return $payment->url ?? $url;
    }

    /** Ouvre la page de paiement de la passerelle. */
    public function checkout(User $owner, SubscriptionPlan $plan, BillingCycle $cycle): array
    {
        $subscription = $this->createPending($owner, $plan, $cycle);
        $credentials = GatewayCredentials::platform();
        $checkout = $this->gateways->for($credentials->provider)->createCheckout(
            $credentials,
            $subscription->amount,
            "LoyerPro {$plan->label()} · {$cycle->label()}",
            self::returnUrl($subscription),
            ['subscription_id' => $subscription->id],
            $owner->phone,
            $owner->name,
            $owner->email,
        );

        $subscription->update(['provider_ref' => $checkout->reference]);

        return [$subscription, $checkout];
    }

    private function createPending(User $owner, SubscriptionPlan $plan, BillingCycle $cycle): Subscription
    {
        if ($plan === SubscriptionPlan::Decouverte) {
            throw new InvalidArgumentException('Le plan Découverte est gratuit.');
        }

        $units = max(Plans::unitsCount($owner->id), 1);
        if (! Plans::fits($plan, $units)) {
            throw new InvalidArgumentException("Le plan {$plan->label()} ne couvre pas {$units} logements.");
        }

        return Subscription::withoutGlobalScopes()->create([
            'owner_id' => $owner->id,
            'plan' => $plan,
            'billing_cycle' => $cycle,
            'units_count' => $units,
            'amount' => Plans::price($plan, $cycle),
            'status' => SubscriptionStatus::Pending,
        ]);
    }

    /** Page de retour après paiement. Le jeton remplace la connexion (voir SubscriptionReturn). */
    public static function returnUrl(Subscription $subscription): string
    {
        return route('billing.return', ['subscription' => $subscription->id, 'token' => self::returnToken($subscription->id)]);
    }

    public static function returnToken(int $subscriptionId): string
    {
        return substr(hash_hmac('sha256', "subscription-return:{$subscriptionId}", (string) config('app.key')), 0, 32);
    }

    /** Paiement ouvert il y a moins de 30 minutes et pas encore confirmé. */
    public function paymentInProgress(int $ownerId): ?Subscription
    {
        return Subscription::withoutGlobalScopes()
            ->where('owner_id', $ownerId)
            ->where('status', SubscriptionStatus::Pending)
            ->whereNotNull('provider_ref')->whereNot('provider_ref', 'like', 'kkp\_%') // widget KKiaPay : confirmé dans la page
            ->where('created_at', '>=', now()->subMinutes(30))
            ->latest('id')->first();
    }

    /** Relit un paiement en attente chez la passerelle. Renvoie true s'il vient d'activer l'abonnement. */
    public function recheck(Subscription $subscription): bool
    {
        if ($subscription->status !== SubscriptionStatus::Pending || ! $subscription->provider_ref) {
            return false;
        }

        $credentials = GatewayCredentials::platform();

        try {
            $status = $this->gateways->for($credentials->provider)->fetchStatus($credentials, $subscription->provider_ref);

            return $this->settle($subscription->provider_ref, $status) !== null;
        } catch (HttpClientException $e) {
            Log::warning('Relecture du paiement impossible', ['reference' => $subscription->provider_ref, 'error' => $e->getMessage()]);

            return false;
        }
    }

    /**
     * Filet de sécurité si le webhook SasPay n'arrive pas (commande abonnements:verifier, toutes les heures).
     *
     * @return int nombre d'abonnements activés
     */
    public function recheckPending(): int
    {
        if (GatewayCredentials::platform()->provider !== 'saspay') {
            return 0;
        }

        return Subscription::withoutGlobalScopes()
            ->where('status', SubscriptionStatus::Pending)
            ->where('created_at', '>=', now()->subDays(2))
            ->latest('id')->limit(100)->get()
            ->filter(fn (Subscription $s) => SasPayGateway::owns($s->provider_ref)) // ignore les références d'un autre fournisseur
            ->filter(fn (Subscription $s) => $this->recheck($s))
            ->count();
    }

    /** Idempotent : seul un abonnement « en attente » peut être activé ou annulé. */
    public function settle(string $reference, GatewayStatus $status): ?Subscription
    {
        return DB::transaction(function () use ($reference, $status) {
            $subscription = Subscription::withoutGlobalScopes()->where('provider_ref', $reference)->lockForUpdate()->first();
            if (! $subscription || $subscription->status !== SubscriptionStatus::Pending) {
                return null;
            }

            if (! $status->approved()) {
                if ($status->status === GatewayStatus::DECLINED) {
                    $subscription->update(['status' => SubscriptionStatus::Cancelled]);
                }

                return null;
            }

            if ($status->amount && $status->amount < $subscription->amount) {
                return null; // montant payé insuffisant : on n'active pas
            }

            // Même plan : on prolonge à partir de la fin actuelle. Changement de plan : départ immédiat.
            $current = Plans::activeSubscription($subscription->owner_id);
            $start = $current && $current->plan === $subscription->plan ? $current->expires_at->toImmutable() : now()->toImmutable();
            if ($current && $current->plan !== $subscription->plan) {
                $current->update(['status' => SubscriptionStatus::Cancelled]);
            }

            $subscription->update([
                'status' => SubscriptionStatus::Active,
                'expires_at' => $subscription->billing_cycle === BillingCycle::Yearly ? $start->addYear() : $start->addMonth(),
            ]);

            AuditLog::record('subscription.activated', $subscription, ['plan' => $subscription->plan->value, 'amount' => $subscription->amount]);

            return $subscription;
        });
    }

    /** Tâche quotidienne : abonnements arrivés à échéance → expirés (retour au plan Découverte). */
    public function expire(): int
    {
        return Subscription::withoutGlobalScopes()
            ->where('status', SubscriptionStatus::Active)
            ->where('expires_at', '<=', now())
            ->update(['status' => SubscriptionStatus::Expired, 'updated_at' => now()]);
    }
}
