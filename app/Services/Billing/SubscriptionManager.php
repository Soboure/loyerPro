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
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Abonnements payés en Mobile Money sur le compte marchand de LoyerPro (FedaPay / KKiaPay).
 */
class SubscriptionManager
{
    public function __construct(private GatewayManager $gateways) {}

    public function checkout(User $owner, SubscriptionPlan $plan, BillingCycle $cycle): array
    {
        if ($plan === SubscriptionPlan::Decouverte) {
            throw new InvalidArgumentException('Le plan Découverte est gratuit.');
        }

        $units = max(Plans::unitsCount($owner->id), 1);
        if (! Plans::fits($plan, $units)) {
            throw new InvalidArgumentException("Le plan {$plan->label()} ne couvre pas {$units} logements.");
        }
        $amount = Plans::price($plan, $cycle);

        $subscription = Subscription::withoutGlobalScopes()->create([
            'owner_id' => $owner->id,
            'plan' => $plan,
            'billing_cycle' => $cycle,
            'units_count' => $units,
            'amount' => $amount,
            'status' => SubscriptionStatus::Pending,
        ]);

        $credentials = GatewayCredentials::platform();
        $checkout = $this->gateways->for($credentials->provider)->createCheckout(
            $credentials,
            $amount,
            "LoyerPro {$plan->label()} · {$cycle->label()}",
            route('billing'),
            ['subscription_id' => $subscription->id],
            $owner->phone,
        );

        $subscription->update(['provider_ref' => $checkout->reference]);

        return [$subscription, $checkout];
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
