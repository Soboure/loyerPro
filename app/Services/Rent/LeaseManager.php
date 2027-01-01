<?php

namespace App\Services\Rent;

use App\Enums\DueStatus;
use App\Enums\LeaseStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\UnitStatus;
use App\Events\LeaseStarted;
use App\Models\AuditLog;
use App\Models\Due;
use App\Models\Lease;
use App\Models\Receipt;
use App\Models\Tenant;
use App\Models\Unit;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/** Début et fin d'un bail, avec tout ce qui en découle (logement, échéances, mois d'avance). */
class LeaseManager
{
    public function __construct(private DueGenerator $dues) {}

    /**
     * Démarre un bail : logement occupé, échéances jusqu'au mois en cours,
     * et les mois d'avance déjà versés deviennent des échéances payées avec quittance.
     *
     * @param  array{rent_amount:int, due_day:int, deposit_amount:int, advance_months:int, start_date:string, end_date?:?string}  $data
     */
    public function start(Unit $unit, Tenant $tenant, array $data): Lease
    {
        if ($unit->owner_id !== $tenant->owner_id) {
            throw new InvalidArgumentException('Le locataire et le logement doivent appartenir au même propriétaire.');
        }

        return DB::transaction(function () use ($unit, $tenant, $data) {
            if ($unit->leases()->where('status', LeaseStatus::Active)->lockForUpdate()->exists()) {
                throw new InvalidArgumentException("« {$unit->label} » a déjà un bail actif.");
            }

            $lease = $unit->leases()->create([
                'tenant_id' => $tenant->id,
                'rent_amount' => $data['rent_amount'],
                'due_day' => $data['due_day'],
                'deposit_amount' => $data['deposit_amount'] ?? 0,
                'advance_months' => $data['advance_months'] ?? 0,
                'start_date' => $data['start_date'],
                'end_date' => $data['end_date'] ?? null,
                'status' => LeaseStatus::Active,
            ]);

            $unit->update(['status' => UnitStatus::Occupied]);

            $this->dues->generateForLease($lease, CarbonImmutable::today());

            $firstMonth = $lease->start_date->toImmutable()->startOfMonth();
            for ($i = 0; $i < $lease->advance_months; $i++) {
                $due = $this->dues->ensureDue($lease, $firstMonth->addMonths($i));
                $this->markPaidInAdvance($due);
            }

            LeaseStarted::dispatch($lease);

            return $lease;
        });
    }

    /**
     * Termine un bail : le logement redevient libre et les échéances futures
     * encore impayées sont supprimées.
     */
    public function end(Lease $lease, CarbonImmutable $endDate): void
    {
        DB::transaction(function () use ($lease, $endDate) {
            $lease->update(['status' => LeaseStatus::Ended, 'end_date' => $endDate]);
            $lease->unit->update(['status' => UnitStatus::Free]);

            $lease->dues()
                ->where('period', '>', $endDate->format('Y-m'))
                ->where('amount_paid', 0)
                ->whereDoesntHave('payments')
                ->delete();

            AuditLog::record('lease.ended', $lease, ['end_date' => $endDate->toDateString()]);
        });
    }

    private function markPaidInAdvance(Due $due): void
    {
        if ($due->status === DueStatus::Paid) {
            return;
        }

        $payment = $due->payments()->create([
            'owner_id' => $due->owner_id,
            'amount' => $due->remaining(),
            'method' => PaymentMethod::Cash,
            'status' => PaymentStatus::Confirmed,
            'paid_at' => $due->lease->start_date,
            'confirmed_by' => auth()->id(),
            'confirmed_at' => now(),
        ]);

        $due->update(['amount_paid' => $due->amount, 'status' => DueStatus::Paid]);

        // Mois déjà réglés à l'entrée : quittance sans message WhatsApp, PDF généré à la première ouverture.
        Receipt::create([
            'owner_id' => $due->owner_id,
            'payment_id' => $payment->id,
            'number' => Receipt::nextNumber(),
        ]);
    }
}
