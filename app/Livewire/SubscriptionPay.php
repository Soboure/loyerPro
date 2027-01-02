<?php

namespace App\Livewire;

use App\Enums\BillingCycle;
use App\Enums\SubscriptionPlan;
use App\Services\Billing\Plans;
use App\Services\Billing\SubscriptionManager;
use App\Services\Payments\SasPayGateway;
use App\Support\PhoneNumber;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\HttpClientException;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use RuntimeException;

/**
 * Payer son abonnement sans quitter LoyerPro : le client choisit son réseau, vérifie son numéro, puis tape
 * son code secret sur son téléphone. Le résultat s'affiche ensuite dans SubscriptionReturn.
 * « Carte ou autre pays » ouvre la page de paiement de SasPay.
 */
#[Title('Payer mon abonnement')]
class SubscriptionPay extends Component
{
    #[Locked]
    public string $plan;

    #[Locked]
    public string $cycle;

    public string $network = '';

    public string $phone = '';

    public function mount(string $plan, string $cycle): void
    {
        abort_unless(auth()->user()->isOwner(), 403);
        abort_unless(SubscriptionManager::paysByPhone(), 404);

        $chosen = SubscriptionPlan::tryFrom($plan);
        abort_unless($chosen && $chosen !== SubscriptionPlan::Decouverte && BillingCycle::tryFrom($cycle), 404);
        abort_unless(Plans::fits($chosen, Plans::unitsCount(auth()->id())), 404);

        $this->plan = $plan;
        $this->cycle = $cycle;

        // Numéro du compte déjà rempli, sauf pour la diaspora (pas de Mobile Money béninois à ce numéro).
        $own = (string) auth()->user()->phone;
        $this->phone = str_starts_with($own, '+229') ? substr($own, 4) : '';
    }

    public function pay(SubscriptionManager $manager)
    {
        $this->validate(['network' => 'required|in:'.implode(',', array_keys(SasPayGateway::PHONE_NETWORKS))], [
            'network.*' => 'Choisissez MTN, Moov ou Celtiis.',
        ]);

        $phone = PhoneNumber::normalize($this->phone);
        if (! $phone || ! str_starts_with($phone, '+229')) {
            $this->addError('phone', 'Écrivez un numéro du Bénin, par exemple 01 97 00 00 00.');

            return;
        }

        $this->throttle();

        try {
            return $this->redirect($manager->payByPhone(auth()->user(), SubscriptionPlan::from($this->plan), BillingCycle::from($this->cycle), $this->network, $phone));
        } catch (ConnectionException $e) {
            // On ne sait pas si SasPay a reçu la demande : il ne faut pas que le client valide deux paiements.
            report($e);
            $this->addError('pay', 'La connexion est trop lente. Si une demande de paiement arrive sur votre téléphone, refusez-la, puis réessayez ici.');
        } catch (HttpClientException|RuntimeException $e) {
            report($e);
            $this->addError('pay', 'Le paiement n\'a pas pu démarrer. Vérifiez le réseau et le numéro, puis réessayez.');
        }
    }

    /** Page de paiement de SasPay : carte bancaire et Mobile Money des autres pays. */
    public function otherWay(SubscriptionManager $manager)
    {
        $this->throttle();

        try {
            [, $checkout] = $manager->checkout(auth()->user(), SubscriptionPlan::from($this->plan), BillingCycle::from($this->cycle));

            return $this->redirect($checkout->url);
        } catch (HttpClientException|RuntimeException $e) {
            report($e);
            $this->addError('pay', "Le paiement ne s'ouvre pas pour le moment. Réessayez dans quelques minutes.");
        }
    }

    private function throttle(): void
    {
        $key = 'billing:'.auth()->id();
        abort_if(RateLimiter::tooManyAttempts($key, 10), 429);
        RateLimiter::hit($key, 600);
    }

    public function render()
    {
        $plan = SubscriptionPlan::from($this->plan);
        $cycle = BillingCycle::from($this->cycle);

        return view('livewire.subscription-pay', [
            'planLabel' => $plan->label(),
            'price' => Plans::price($plan, $cycle),
            'period' => $cycle === BillingCycle::Yearly ? 'pour 1 an' : 'pour 1 mois',
            'networks' => SasPayGateway::PHONE_NETWORKS,
        ]);
    }
}
