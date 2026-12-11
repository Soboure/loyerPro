<?php

namespace App\Services\Rent;

use App\Enums\DueStatus;
use App\Enums\LeaseStatus;
use App\Models\Due;
use App\Models\Lease;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * Crée les échéances mensuelles. Idempotent : unique(lease_id, period) en base
 * et firstOrCreate ici, donc relancer la génération ne crée jamais de doublon.
 */
class DueGenerator
{
    /**
     * Échéances du mois pour tous les baux actifs (tâche planifiée du 1er).
     * Hors session : aucun global scope, tous les propriétaires sont traités.
     *
     * @return int nombre d'échéances créées
     */
    public function generateForMonth(CarbonImmutable $month): int
    {
        $start = $month->startOfMonth();
        $created = 0;

        Lease::withoutGlobalScopes()
            ->where('status', LeaseStatus::Active)
            ->whereDate('start_date', '<=', $start->endOfMonth())
            ->where(fn (Builder $q) => $q->whereNull('end_date')->orWhereDate('end_date', '>=', $start))
            ->chunkById(200, function ($leases) use ($start, &$created) {
                foreach ($leases as $lease) {
                    $created += (int) $this->ensureDue($lease, $start)->wasRecentlyCreated;
                }
            });

        return $created;
    }

    /**
     * Échéances d'un bail depuis son début jusqu'au mois $until inclus
     * (utile quand un bail commence dans le passé).
     */
    public function generateForLease(Lease $lease, CarbonImmutable $until): int
    {
        $created = 0;

        for ($month = $lease->start_date->toImmutable()->startOfMonth(); $month <= $until->startOfMonth(); $month = $month->addMonth()) {
            if ($lease->end_date && $month > $lease->end_date->toImmutable()) {
                break;
            }
            $created += (int) $this->ensureDue($lease, $month)->wasRecentlyCreated;
        }

        return $created;
    }

    public function ensureDue(Lease $lease, CarbonImmutable $month): Due
    {
        $dueDate = $this->dueDate($lease, $month);

        return Due::withoutGlobalScopes()->firstOrCreate(
            ['lease_id' => $lease->id, 'period' => $month->format('Y-m')],
            [
                'owner_id' => $lease->owner_id,
                'amount' => $lease->rent_amount,
                'due_date' => $dueDate,
                'status' => $dueDate->isBefore(CarbonImmutable::today()) ? DueStatus::Overdue : DueStatus::Upcoming,
            ],
        );
    }

    /**
     * Le jour d'échéance du bail dans le mois, mais jamais avant l'entrée dans les lieux.
     */
    public function dueDate(Lease $lease, CarbonImmutable $month): CarbonImmutable
    {
        $date = $month->startOfMonth()->setDay($lease->due_day);
        $start = $lease->start_date->toImmutable()->startOfDay();

        return $date->isBefore($start) ? $start : $date;
    }
}
