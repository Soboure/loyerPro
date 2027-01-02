<?php

namespace App\Livewire\Settings;

use App\Enums\PaymentProvider;
use App\Models\PaymentAccount;
use App\Services\Billing\Plans;
use App\Support\PhoneNumber;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Réglages d'encaissement : numéro MoMo du propriétaire et compte FedaPay / KKiaPay. */
#[Title('Moyens de paiement')]
class PaymentAccounts extends Component
{
    public string $momoNumber = '';

    public string $provider = ''; // fedapay | kkiapay

    public string $secretKey = '';

    public string $publicKey = '';

    public string $webhookSecret = '';

    public bool $sandbox = true;

    public ?string $notice = null;

    public function mount(): void
    {
        abort_unless(auth()->user()->isOwner(), 403);

        $momo = PaymentAccount::firstWhere('provider', PaymentProvider::MomoDirect);
        $this->momoNumber = $momo?->momo_number ?? auth()->user()->phone;

        if ($online = $this->onlineAccounts()->first()) {
            $this->provider = $online->provider->value;
            $this->publicKey = (string) $online->public_key;
            $this->sandbox = (bool) $online->sandbox;
        }
    }

    public function saveMomo(): void
    {
        $phone = PhoneNumber::normalizeFor(auth()->user(), $this->momoNumber);
        if (! $phone) {
            $this->addError('momoNumber', PhoneNumber::INVALID_MESSAGE);

            return;
        }

        PaymentAccount::updateOrCreate(
            ['owner_id' => auth()->id(), 'provider' => PaymentProvider::MomoDirect],
            ['momo_number' => $phone, 'is_default' => true],
        );
        $this->momoNumber = $phone;
        $this->notice = 'Numéro MoMo enregistré.';
    }

    public function saveOnline(): void
    {
        if (! Plans::ownerHas(auth()->id(), 'online_payments')) {
            $this->addError('provider', 'Le paiement en ligne est inclus dans le plan Pro.');

            return;
        }

        $this->validate([
            'provider' => ['required', 'in:fedapay,kkiapay'],
            'secretKey' => ['required', 'string', 'max:255'],
            'publicKey' => ['nullable', 'string', 'max:255'],
            'webhookSecret' => ['required', 'string', 'max:255'],
        ], [], ['provider' => 'fournisseur', 'secretKey' => 'clé secrète', 'publicKey' => 'clé publique', 'webhookSecret' => 'secret du webhook']);

        // Un seul compte connecté à la fois : on remplace l'éventuel autre fournisseur.
        $this->onlineAccounts()->where('provider', '!=', $this->provider)->delete();

        PaymentAccount::updateOrCreate(
            ['owner_id' => auth()->id(), 'provider' => $this->provider],
            [
                'api_key' => $this->secretKey,
                'public_key' => $this->publicKey ?: null,
                'webhook_secret' => $this->webhookSecret,
                'sandbox' => $this->sandbox,
            ],
        );

        $this->reset(['secretKey', 'webhookSecret']);
        $this->notice = 'Compte connecté. Vos locataires peuvent payer en ligne.';
    }

    public function disconnect(): void
    {
        $this->onlineAccounts()->delete();
        $this->reset(['provider', 'secretKey', 'publicKey', 'webhookSecret']);
        $this->notice = 'Compte déconnecté.';
    }

    /** Compte marchand connecté (FedaPay ou KKiaPay), par opposition au MoMo direct. */
    private function onlineAccounts(): Builder
    {
        return PaymentAccount::whereIn('provider', [PaymentProvider::Fedapay, PaymentProvider::Kkiapay]);
    }

    public function render()
    {
        $online = $this->onlineAccounts()->first();

        return view('livewire.settings.payment-accounts', [
            'online' => $online,
            'locked' => ! Plans::ownerHas(auth()->id(), 'online_payments'),
            'webhookUrl' => $online ? route('webhooks.payments', ['provider' => $online->provider->value, 'account' => $online->id]) : null,
        ]);
    }
}
