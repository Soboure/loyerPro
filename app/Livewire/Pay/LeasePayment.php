<?php

namespace App\Livewire\Pay;

use App\Enums\PaymentProvider;
use App\Enums\PaymentStatus;
use App\Http\Controllers\ReceiptController;
use App\Models\Due;
use App\Models\Lease;
use App\Models\Payment;
use App\Models\PaymentAccount;
use App\Models\Receipt;
use App\Services\Billing\Plans;
use App\Services\Payments\GatewayCredentials;
use App\Services\Payments\GatewayManager;
use App\Services\Rent\PaymentRecorder;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Page de paiement du locataire : sans compte, ouverte depuis le lien WhatsApp.
 * Gros boutons, très peu de texte.
 */
#[Layout('layouts::guest')]
class LeasePayment extends Component
{
    #[Locked]
    public int $leaseId;

    public string $mode = 'choose'; // choose | direct | sent

    public string $amount = '';

    public string $reference = '';

    public function mount(int $lease): void
    {
        $this->leaseId = Lease::withoutGlobalScopes()->findOrFail($lease)->id;
        $this->amount = (string) $this->nextDue()?->remaining();
    }

    private function lease(): Lease
    {
        // Page publique : sans filtre par propriétaire, y compris si le visiteur est connecté à un autre compte.
        return Lease::withoutGlobalScopes()->with([
            'unit' => fn ($q) => $q->withoutGlobalScopes(),
            'unit.property' => fn ($q) => $q->withoutGlobalScopes(),
            'tenant' => fn ($q) => $q->withoutGlobalScopes(),
            'owner',
        ])->findOrFail($this->leaseId);
    }

    private function nextDue(): ?Due
    {
        return Due::withoutGlobalScopes()->where('lease_id', $this->leaseId)
            ->whereColumn('amount_paid', '<', 'amount')->orderBy('period')->first();
    }

    private function accounts()
    {
        $ownerId = $this->lease()->owner_id;

        // Le lien connecté FedaPay / KKiaPay est réservé au plan Pro ; MoMo direct reste toujours possible.
        return PaymentAccount::withoutGlobalScopes()->where('owner_id', $ownerId)->get()
            ->filter(fn ($a) => $a->provider === PaymentProvider::MomoDirect || Plans::ownerHas($ownerId, 'online_payments'))
            ->values();
    }

    /** Lien connecté FedaPay / KKiaPay du propriétaire (plan Pro). */
    public function payOnline(GatewayManager $gateways, PaymentRecorder $recorder)
    {
        $due = $this->nextDue();
        $account = $this->accounts()->first(fn ($a) => $a->provider !== PaymentProvider::MomoDirect);
        if (! $due || ! $account) {
            return;
        }

        $this->throttle();
        $lease = $this->lease();
        $credentials = GatewayCredentials::fromAccount($account);
        $returnUrl = URL::temporarySignedRoute('pay.show', now()->addDays(90), ['lease' => $lease->id]);

        $checkout = $gateways->for($account->provider->value)->createCheckout(
            $credentials,
            $due->remaining(),
            "Loyer {$due->period} · {$lease->unit->label}",
            $returnUrl,
            ['due_id' => $due->id, 'payment_account_id' => $account->id],
            $lease->tenant->phone,
        );

        $recorder->startGatewayPayment($due, $due->remaining(), $account->provider->value, $checkout->reference);

        if ($checkout->url) {
            return $this->redirect($checkout->url);
        }

        // KKiaPay : ouverture du widget côté navigateur.
        $this->dispatch('open-kkiapay', amount: $due->remaining(), key: $account->public_key, sandbox: (bool) $account->sandbox, reference: $checkout->reference);
    }

    /** Retour du widget KKiaPay : on relit le statut chez KKiaPay avant de valider. */
    public function kkiapayDone(string $localReference, string $transactionId, GatewayManager $gateways, PaymentRecorder $recorder): void
    {
        $payment = Payment::withoutGlobalScopes()->where('provider_ref', $localReference)
            ->where('status', PaymentStatus::Pending)
            ->whereIn('due_id', Due::withoutGlobalScopes()->where('lease_id', $this->leaseId)->select('id'))->first();
        $account = $this->accounts()->firstWhere('provider', PaymentProvider::Kkiapay);
        if (! $payment || ! $account) {
            return;
        }

        try {
            $payment->update(['provider_ref' => $transactionId]);
        } catch (UniqueConstraintViolationException) {
            return; // transaction déjà utilisée pour un autre paiement
        }

        $status = $gateways->for('kkiapay')->fetchStatus(GatewayCredentials::fromAccount($account), $transactionId);
        $recorder->settleGatewayPayment($account, $transactionId, $status);
    }

    /** « J'ai envoyé l'argent » sur le numéro MoMo du propriétaire : en attente de sa confirmation. */
    public function declareSent(PaymentRecorder $recorder): void
    {
        $this->validate([
            'amount' => ['required', 'integer', 'min:1'],
            'reference' => ['nullable', 'string', 'max:100'],
        ], [], ['amount' => 'montant', 'reference' => 'référence']);

        $this->throttle();
        $due = $this->nextDue();
        if (! $due) {
            return;
        }

        try {
            $recorder->declareMomoDirect($due, min((int) $this->amount, $due->remaining()), trim($this->reference) ?: null);
        } catch (InvalidArgumentException $e) {
            $this->addError('amount', $e->getMessage());

            return;
        } catch (QueryException) {
            $this->addError('reference', 'Cette référence a déjà été envoyée.');

            return;
        }

        $this->mode = 'sent';
    }

    private function throttle(): void
    {
        $key = 'pay:'.$this->leaseId.'|'.request()->ip();
        abort_if(RateLimiter::tooManyAttempts($key, 10), 429, 'Trop de tentatives, réessayez plus tard.');
        RateLimiter::hit($key, 600);
    }

    public function render()
    {
        $lease = $this->lease();
        $dues = Due::withoutGlobalScopes()->where('lease_id', $lease->id)->orderBy('period')->get();
        $accounts = $this->accounts();

        $receipts = Receipt::withoutGlobalScopes()
            ->whereIn('payment_id', Payment::withoutGlobalScopes()->whereIn('due_id', $dues->pluck('id'))->select('id'))
            ->with(['payment' => fn ($q) => $q->withoutGlobalScopes()->with(['due' => fn ($q) => $q->withoutGlobalScopes()])])
            ->latest('id')->take(6)->get()
            ->map(fn ($r) => ['number' => $r->number, 'period' => $r->payment->due->period, 'amount' => $r->payment->amount, 'url' => ReceiptController::publicUrl($r)]);

        return view('livewire.pay.lease-payment', [
            'lease' => $lease,
            'due' => $this->nextDue(),
            'totalDue' => (int) $dues->where('due_date', '<=', today())->sum(fn ($d) => $d->remaining()),
            'hasPending' => Payment::withoutGlobalScopes()->whereIn('due_id', $dues->pluck('id'))->where('status', 'pending')->where('method', 'momo_direct')->exists(),
            'justPaid' => Payment::withoutGlobalScopes()->whereIn('due_id', $dues->pluck('id'))->where('status', 'confirmed')->where('method', 'momo_link')->where('updated_at', '>=', now()->subMinutes(15))->exists(),
            'online' => $accounts->first(fn ($a) => $a->provider !== PaymentProvider::MomoDirect),
            'momoNumber' => $accounts->firstWhere('provider', PaymentProvider::MomoDirect)?->momo_number ?? $lease->owner->phone,
            'receipts' => $receipts,
        ])->title('Payer mon loyer');
    }
}
