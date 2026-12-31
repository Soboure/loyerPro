<?php

namespace App\Livewire;

use App\Enums\BillingCycle;
use App\Enums\SubscriptionPlan;
use App\Enums\SubscriptionStatus;
use App\Models\Subscription;
use App\Services\Billing\Plans;
use App\Services\Billing\SubscriptionManager;
use App\Services\Payments\GatewayCredentials;
use App\Services\Payments\GatewayManager;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Abonnement')]
class Billing extends Component
{
    public string $cycle = 'monthly';

    public function mount(): void
    {
        abort_unless(auth()->user()->isOwner(), 403);
    }

    public function subscribe(string $plan, SubscriptionManager $manager)
    {
        $plan = SubscriptionPlan::tryFrom($plan);
        abort_unless($plan && $plan !== SubscriptionPlan::Decouverte, 422);

        if (! Plans::fits($plan, Plans::unitsCount(auth()->id()))) {
            $this->addError('plan', "Vous avez trop de logements pour le plan {$plan->label()}.");

            return;
        }

        $key = 'billing:'.auth()->id();
        abort_if(RateLimiter::tooManyAttempts($key, 10), 429);
        RateLimiter::hit($key, 600);

        [$subscription, $checkout] = $manager->checkout(auth()->user(), $plan, BillingCycle::from($this->cycle));

        if ($checkout->url) {
            return $this->redirect($checkout->url);
        }

        $platform = GatewayCredentials::platform();
        $this->dispatch('open-kkiapay', amount: $subscription->amount, key: $platform->publicKey, sandbox: $platform->sandbox, reference: $checkout->reference);
    }

    /** Retour du widget KKiaPay : statut relu chez KKiaPay avant activation. */
    public function kkiapayDone(string $localReference, string $transactionId, GatewayManager $gateways, SubscriptionManager $manager): void
    {
        $subscription = Subscription::where('provider_ref', $localReference)->where('status', SubscriptionStatus::Pending)->first();
        if (! $subscription) {
            return;
        }
        try {
            $subscription->update(['provider_ref' => $transactionId]);
        } catch (UniqueConstraintViolationException) {
            return; // transaction déjà utilisée pour un autre abonnement
        }

        $platform = GatewayCredentials::platform();
        $manager->settle($transactionId, $gateways->for($platform->provider)->fetchStatus($platform, $transactionId));
    }

    public function render()
    {
        $ownerId = auth()->id();
        $units = Plans::unitsCount($ownerId);
        $cycle = BillingCycle::tryFrom($this->cycle) ?? BillingCycle::Monthly;

        return view('livewire.billing', [
            'current' => Plans::activeSubscription($ownerId),
            'plan' => Plans::planFor($ownerId),
            'units' => $units,
            'suggested' => Plans::suggestedFor($units + 1),
            'canAddUnit' => Plans::canAddUnit($ownerId),
            'maxUnits' => Plans::MAX_UNITS[Plans::planFor($ownerId)->value],
            'offers' => collect(Plans::CARDS)->map(fn ($card, $key) => $card + [
                'plan' => SubscriptionPlan::from($key),
                'price' => Plans::price(SubscriptionPlan::from($key), $cycle),
                'fits' => Plans::fits(SubscriptionPlan::from($key), $units),
            ]),
            'history' => Subscription::latest('id')->take(10)->get(),
        ]);
    }
}
