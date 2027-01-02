<?php

namespace App\Livewire;

use App\Enums\PaymentStatus;
use App\Enums\UnitStatus;
use App\Models\Due;
use App\Models\Lease;
use App\Models\Payment;
use App\Models\Property;
use App\Models\Unit;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Accueil du propriétaire : loyers du mois, retardataires, paiements à confirmer. */
#[Title('Accueil')]
class Dashboard extends Component
{
    public function render()
    {
        $period = now()->format('Y-m');
        $monthDues = Due::where('period', $period)->get(['amount', 'amount_paid']);
        $expected = (int) $monthDues->sum('amount');
        $collected = (int) $monthDues->sum('amount_paid');

        $late = Due::with('lease.tenant', 'lease.unit')
            // Le passage en « en retard » est fait chaque matin par la tâche planifiée loyers:rappels ;
            // ici on se fie aux montants pour ne rien rater entre deux passages.
            ->whereColumn('amount_paid', '<', 'amount')
            ->whereDate('due_date', '<', today())
            ->orderBy('due_date')
            ->get();

        return view('livewire.dashboard', [
            // Guide des premiers pas, affiché tant qu'aucun locataire n'est installé.
            'starting' => auth()->user()->isOwner() && ! Lease::exists(),
            'firstProperty' => Property::oldest('id')->first(),
            'propertiesCount' => Property::count(),
            'unitsCount' => Unit::count(),
            'occupiedCount' => Unit::where('status', UnitStatus::Occupied)->count(),
            'expected' => $expected,
            'collected' => $collected,
            'rate' => $expected > 0 ? (int) round($collected * 100 / $expected) : null,
            'arrears' => (int) $late->sum(fn ($d) => $d->remaining()),
            'lateCount' => $late->pluck('lease_id')->unique()->count(),
            // Un retardataire par bail (et non une ligne par mois) : liste courte et lisible sur téléphone.
            'late' => $late->groupBy('lease_id')->map(fn ($dues) => (object) [
                'lease' => $dues->first()->lease,
                'total' => (int) $dues->sum(fn ($d) => $d->remaining()),
                'periods' => $dues->pluck('period'),
            ])->values()->take(10),
            'pending' => Payment::with('due.lease.tenant')->where('status', PaymentStatus::Pending)->latest('id')->get(),
        ]);
    }
}
