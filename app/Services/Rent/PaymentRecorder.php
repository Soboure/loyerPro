<?php

namespace App\Services\Rent;

use App\Enums\DueStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Events\PaymentConfirmed;
use App\Models\AuditLog;
use App\Models\Due;
use App\Models\Lease;
use App\Models\Payment;
use App\Models\PaymentAccount;
use App\Models\Receipt;
use App\Services\Payments\GatewayStatus;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Enregistre les encaissements saisis par le propriétaire ou son gestionnaire.
 * L'argent ne transite jamais par LoyerPro : on consigne ce qui a été reçu.
 */
class PaymentRecorder
{
    /** Total restant dû sur les échéances existantes du bail (y compris le mois à venir). */
    public function outstanding(Lease $lease): int
    {
        return (int) $lease->dues()->get()->sum(fn (Due $d) => $d->remaining());
    }

    /**
     * Encaisse un montant sur un bail : il est réparti sur les échéances
     * les plus anciennes d'abord. Un paiement partiel laisse l'échéance en « partiel ».
     * Une ligne de paiement (et une quittance) est créée par échéance couverte.
     *
     * @return Collection<int, Payment>
     */
    public function record(Lease $lease, int $amount, PaymentMethod $method, CarbonInterface $paidAt, ?string $reference = null): Collection
    {
        if (! in_array($method, [PaymentMethod::Cash, PaymentMethod::MomoDirect], true)) {
            throw new InvalidArgumentException('Seuls les paiements en espèces et MoMo direct se saisissent à la main.');
        }

        return DB::transaction(function () use ($lease, $amount, $method, $paidAt, $reference) {
            $dues = $lease->dues()->whereColumn('amount_paid', '<', 'amount')->orderBy('period')->lockForUpdate()->get();
            $outstanding = (int) $dues->sum(fn (Due $d) => $d->remaining());

            if ($amount <= 0 || $amount > $outstanding) {
                throw new InvalidArgumentException('Le montant doit être compris entre 1 et '.number_format($outstanding, 0, ',', ' ').' F (reste dû).');
            }

            $payments = collect();
            $left = $amount;

            foreach ($dues as $i => $due) {
                if ($left === 0) {
                    break;
                }
                $part = min($left, $due->remaining());
                $left -= $part;

                $payment = $due->payments()->create([
                    'owner_id' => $due->owner_id,
                    'amount' => $part,
                    'method' => $method,
                    // Référence MoMo : unique, donc une même transaction ne peut pas être saisie deux fois.
                    'provider_ref' => $reference ? ($i === 0 ? $reference : "{$reference}#{$i}") : null,
                    'status' => PaymentStatus::Confirmed,
                    'paid_at' => $paidAt,
                    'confirmed_by' => auth()->id(),
                    'confirmed_at' => now(),
                ]);

                $this->apply($due, $payment);
                $payments->push($payment);
            }

            AuditLog::record('payment.recorded_manually', $lease, [
                'amount' => $amount,
                'method' => $method->value,
                'reference' => $reference,
                'payment_ids' => $payments->pluck('id')->all(),
            ]);

            return $payments;
        });
    }

    /**
     * MoMo direct : le propriétaire confirme en un clic un paiement déclaré « en attente ».
     */
    public function confirm(Payment $payment): void
    {
        DB::transaction(function () use ($payment) {
            $payment = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();

            if ($payment->status !== PaymentStatus::Pending) {
                return; // déjà traité : un double clic ne compte pas deux fois
            }

            $due = Due::whereKey($payment->due_id)->lockForUpdate()->firstOrFail();

            if ($payment->amount > $due->remaining()) {
                throw new InvalidArgumentException('Ce paiement dépasse le reste dû de l\'échéance.');
            }

            $payment->update([
                'status' => PaymentStatus::Confirmed,
                'confirmed_by' => auth()->id(),
                'confirmed_at' => now(),
                'paid_at' => $payment->paid_at ?? now(),
            ]);

            $this->apply($due, $payment);

            AuditLog::record('payment.confirmed_manually', $payment, ['amount' => $payment->amount]);
        });
    }

    /**
     * Le locataire déclare avoir envoyé l'argent sur le numéro MoMo du propriétaire.
     * Le paiement reste « en attente » jusqu'au clic « J'ai reçu l'argent » du propriétaire.
     */
    public function declareMomoDirect(Due $due, int $amount, ?string $reference = null): Payment
    {
        if ($amount <= 0 || $amount > $due->remaining()) {
            throw new InvalidArgumentException('Le montant doit être compris entre 1 et '.number_format($due->remaining(), 0, ',', ' ').' F.');
        }

        return $due->payments()->create([
            'owner_id' => $due->owner_id,
            'amount' => $amount,
            'method' => PaymentMethod::MomoDirect,
            'provider_ref' => $reference,
            'status' => PaymentStatus::Pending,
            'paid_at' => now(),
        ]);
    }

    /** Lien connecté : paiement « en attente » créé au moment où le locataire ouvre la page du fournisseur. */
    public function startGatewayPayment(Due $due, int $amount, string $provider, string $reference): Payment
    {
        return $due->payments()->create([
            'owner_id' => $due->owner_id,
            'amount' => $amount,
            'method' => PaymentMethod::MomoLink,
            'provider' => $provider,
            'provider_ref' => $reference,
            'status' => PaymentStatus::Pending,
        ]);
    }

    /**
     * Confirmation automatique (webhook ou retour du widget), APRÈS relecture du statut
     * chez le fournisseur. Idempotent sur provider_ref : un webhook reçu deux fois
     * ne compte jamais deux fois. La recherche est limitée au propriétaire et au fournisseur du compte
     * interrogé : les références (numéros FedaPay) ne sont pas uniques d'un compte marchand à l'autre.
     *
     * @return Payment|null le paiement confirmé, ou null s'il l'était déjà / introuvable
     */
    public function settleGatewayPayment(PaymentAccount $account, string $reference, GatewayStatus $status): ?Payment
    {
        return DB::transaction(function () use ($account, $reference, $status) {
            $payment = Payment::withoutGlobalScopes()
                ->where('owner_id', $account->owner_id)
                ->where('provider', $account->provider)
                ->where('provider_ref', $reference)
                ->lockForUpdate()
                ->first();

            if (! $payment || $payment->status !== PaymentStatus::Pending) {
                return null;
            }

            if (! $status->approved()) {
                if ($status->status === GatewayStatus::DECLINED) {
                    $payment->update(['status' => PaymentStatus::Failed]);
                }

                return null;
            }

            $due = Due::withoutGlobalScopes()->whereKey($payment->due_id)->lockForUpdate()->firstOrFail();
            // On consigne ce que le fournisseur confirme avoir reçu. Si le mois a été réglé entre-temps
            // (espèces par exemple), l'échéance reste plafonnée et le trop-perçu est tracé.
            $amount = $status->amount ?: $payment->amount;
            $excess = max(0, $amount - $due->remaining());

            $payment->update([
                'amount' => $amount,
                'status' => PaymentStatus::Confirmed,
                'paid_at' => now(),
                'confirmed_at' => now(),
            ]);

            $this->apply($due, $payment);

            if ($excess > 0) {
                AuditLog::record('payment.overpaid', $payment, ['amount' => $amount, 'excess' => $excess]);
            }

            return $payment;
        });
    }

    public function reject(Payment $payment): void
    {
        if ($payment->status !== PaymentStatus::Pending) {
            return;
        }

        $payment->update(['status' => PaymentStatus::Failed, 'confirmed_by' => auth()->id(), 'confirmed_at' => now()]);
        AuditLog::record('payment.rejected', $payment, ['amount' => $payment->amount]);
    }

    private function apply(Due $due, Payment $payment): void
    {
        $due->amount_paid += $payment->amount;
        // Garde-fou : jamais plus que le montant de l'échéance.
        $due->amount_paid = min($due->amount_paid, $due->amount);
        $due->status = $due->amount_paid >= $due->amount ? DueStatus::Paid : DueStatus::Partial;
        $due->save();

        // Quittance numérotée ; le PDF et l'envoi WhatsApp suivent PaymentConfirmed.
        $receipt = Receipt::create([
            'owner_id' => $payment->owner_id,
            'payment_id' => $payment->id,
            'number' => Receipt::nextNumber(),
        ]);

        // Après validation de la transaction : PDF puis envoi WhatsApp (en file d'attente).
        PaymentConfirmed::dispatch($payment->fresh(), $receipt);
    }
}
