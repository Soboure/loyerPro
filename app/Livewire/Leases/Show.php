<?php

namespace App\Livewire\Leases;

use App\Enums\LeaseStatus;
use App\Enums\PaymentMethod;
use App\Models\Lease;
use App\Models\Notification;
use App\Models\Payment;
use App\Services\Rent\LeaseManager;
use App\Services\Rent\PaymentRecorder;
use App\Support\Format;
use App\Support\PayLink;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Fiche d'un bail : encaisser, confirmer un paiement MoMo, partager le lien de paiement, terminer le bail. */
class Show extends Component
{
    public Lease $lease;

    public bool $ending = false;

    /** Message de confirmation affiché après une action sur la page. */
    public ?string $notice = null;

    /** @var list<int> Paiements qui viennent d'être encaissés : leurs quittances s'affichent sous la confirmation. */
    public array $newPaymentIds = [];

    public string $endDate = '';

    // Encaissement
    public bool $paying = false;

    public string $amount = '';

    public string $method = 'cash';

    public string $paidAt = '';

    public string $reference = '';

    /** ?encaisser=1 : ouvre directement le formulaire d'encaissement (boutons « Encaisser » des autres pages). */
    #[Url(as: 'encaisser', except: false)]
    public bool $openPayment = false;

    public function mount(Lease $lease, PaymentRecorder $recorder): void
    {
        $this->authorize('view', $lease);
        $this->lease = $lease;
        $this->endDate = today()->toDateString();

        if ($this->openPayment && Gate::allows('recordPayment', $lease) && $recorder->outstanding($lease) > 0) {
            $this->startPayment($recorder);
        }
        $this->openPayment = false;
    }

    public function startPayment(PaymentRecorder $recorder): void
    {
        $this->authorize('recordPayment', $this->lease);
        // Montant proposé = ce qui est dû aujourd'hui (le même chiffre qu'à l'écran) ; rien de dû : les loyers à venir.
        $owed = (int) $this->lease->dues()->whereDate('due_date', '<=', today())->get()->sum(fn ($d) => $d->remaining());
        $this->amount = (string) ($owed ?: $recorder->outstanding($this->lease));
        $this->method = PaymentMethod::Cash->value;
        $this->paidAt = today()->toDateString();
        $this->reference = '';
        $this->resetValidation();
        $this->paying = true;
    }

    public function recordPayment(PaymentRecorder $recorder): void
    {
        $this->authorize('recordPayment', $this->lease);

        $this->validate([
            'amount' => ['required', 'integer', 'min:1'],
            'method' => ['required', Rule::in([PaymentMethod::Cash->value, PaymentMethod::MomoDirect->value])],
            'paidAt' => ['required', 'date', 'before_or_equal:today'],
            'reference' => ['nullable', 'string', 'max:100'],
        ], [], ['amount' => 'montant', 'method' => 'mode de paiement', 'paidAt' => 'date du paiement', 'reference' => 'référence']);

        try {
            $payments = $recorder->record(
                $this->lease,
                (int) $this->amount,
                PaymentMethod::from($this->method),
                CarbonImmutable::parse($this->paidAt),
                trim($this->reference) ?: null,
            );
        } catch (InvalidArgumentException $e) {
            $this->addError('amount', $e->getMessage());

            return;
        } catch (QueryException $e) {
            if (str_contains($e->getMessage(), 'provider_ref')) {
                $this->addError('reference', 'Cette référence de transaction a déjà été enregistrée.');

                return;
            }
            throw $e;
        }

        $this->paying = false;
        $this->newPaymentIds = $payments->pluck('id')->all();
        $this->notice = Format::amount((int) $this->amount).' F encaissés. '
            .($payments->count() > 1 ? $payments->count().' reçus créés.' : 'Reçu créé.');
    }

    public function confirmPayment(int $paymentId, PaymentRecorder $recorder): void
    {
        $this->authorize('confirmPayment', $this->lease);
        $payment = Payment::whereIn('due_id', $this->lease->dues()->select('id'))->findOrFail($paymentId);

        try {
            $recorder->confirm($payment);
            $this->newPaymentIds = [$payment->id];
            $this->notice = 'Paiement confirmé. Reçu créé.';
        } catch (InvalidArgumentException $e) {
            $this->addError('payments', $e->getMessage());
        }
    }

    public function rejectPayment(int $paymentId, PaymentRecorder $recorder): void
    {
        $this->authorize('confirmPayment', $this->lease);
        $recorder->reject(Payment::whereIn('due_id', $this->lease->dues()->select('id'))->findOrFail($paymentId));
    }

    public function endLease(LeaseManager $manager): void
    {
        $this->authorize('update', $this->lease);

        if ($this->lease->status !== LeaseStatus::Active) {
            return;
        }

        $this->validate(['endDate' => ['required', 'date', 'after_or_equal:'.$this->lease->start_date->toDateString()]], [], ['endDate' => 'date de fin']);

        $manager->end($this->lease, CarbonImmutable::parse($this->endDate));

        $this->ending = false;
        $this->lease->refresh();
        $this->newPaymentIds = [];
        $this->notice = 'Bail terminé. Le logement est de nouveau libre.';
    }

    public function render()
    {
        $this->lease->load(['unit.property', 'tenant']);
        $dues = $this->lease->dues()->with('payments.receipt')->orderByDesc('period')->get();
        $payments = Payment::whereIn('due_id', $dues->pluck('id'))->with(['due', 'receipt', 'confirmedBy'])->latest('id')->get();

        return view('livewire.leases.show', [
            'dues' => $dues,
            'payLink' => PayLink::for($this->lease),
            'payments' => $payments,
            'newReceipts' => $payments->whereIn('id', $this->newPaymentIds)->filter(fn ($p) => $p->receipt)->sortBy('due.period'),
            'messages' => Notification::where('recipient_phone', $this->lease->tenant->phone)->latest('id')->take(10)->get(),
            'balance' => $dues->where('due_date', '<=', today())->sum(fn ($d) => $d->remaining()),
        ])->title('Bail · '.$this->lease->tenant->name);
    }
}
