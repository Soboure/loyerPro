<?php

namespace App\Livewire;

use App\Enums\SubscriptionStatus;
use App\Models\Subscription;
use App\Services\Billing\SubscriptionManager;
use App\Services\Payments\SasPayGateway;
use Illuminate\Support\Facades\Cache;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Page affichée au retour du paiement : « Paiement réussi, votre abonnement est actif ».
 *
 * Elle s'ouvre tout de suite, puis demande le résultat à la passerelle toutes les 4 secondes : le client
 * n'a jamais à actualiser. Lien à jeton, sans connexion : sur téléphone, le paiement peut s'être ouvert
 * dans un navigateur où le client n'est pas connecté.
 */
#[Title('Paiement')]
#[Layout('layouts::guest')]
class SubscriptionReturn extends Component
{
    /** Environ 2 minutes d'attente, puis un bouton « Vérifier à nouveau ». */
    private const MAX_CHECKS = 30;

    #[Locked]
    public int $subscriptionId;

    #[Locked]
    public int $checks = 0;

    public function mount(int $subscription, string $token): void
    {
        abort_unless(hash_equals(SubscriptionManager::returnToken($subscription), $token), 404);

        $this->subscriptionId = Subscription::withoutGlobalScopes()->findOrFail($subscription)->id;
    }

    public function check(SubscriptionManager $manager): void
    {
        $this->checks++;
        $manager->recheck($this->subscription());
    }

    public function checkAgain(SubscriptionManager $manager): void
    {
        $this->checks = 0;
        $this->check($manager);
    }

    private function subscription(): Subscription
    {
        return Subscription::withoutGlobalScopes()->findOrFail($this->subscriptionId);
    }

    public function render()
    {
        $subscription = $this->subscription();

        return view('livewire.subscription-return', [
            'subscription' => $subscription,
            'paid' => in_array($subscription->status, [SubscriptionStatus::Active, SubscriptionStatus::Expired], true),
            'waiting' => $subscription->status === SubscriptionStatus::Pending,
            'onPhone' => SasPayGateway::isPhonePayment($subscription->provider_ref),
            'instructions' => Cache::get("subscription-instructions:{$subscription->id}"),
            'polling' => $this->checks < self::MAX_CHECKS,
        ]);
    }
}
