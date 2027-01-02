<?php

namespace App\Livewire;

use App\Enums\LeaseStatus;
use App\Models\Lease;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Title;
use Livewire\Component;

/** « Qui vous a payé ? » : choisir le locataire, puis le formulaire d'encaissement de son bail s'ouvre. */
#[Title('Encaisser')]
class Collect extends Component
{
    public string $search = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->canCollect(), 403);
    }

    public function render()
    {
        $term = trim($this->search);

        $rows = Lease::with(['tenant', 'unit.property', 'dues'])
            ->when($term !== '', fn ($q) => $q->where(fn ($q) => $q
                ->whereHas('tenant', fn ($q) => $q->where('name', 'like', "%{$term}%"))
                ->orWhereHas('unit', fn ($q) => $q->where('label', 'like', "%{$term}%"))))
            ->get()
            ->filter(fn (Lease $lease) => Gate::allows('recordPayment', $lease))
            ->map(fn (Lease $lease) => (object) [
                'lease' => $lease,
                // Dû à ce jour (retards compris), et reste total : on peut aussi encaisser un loyer pas encore échu.
                'owed' => (int) $lease->dues->where('due_date', '<=', today())->sum(fn ($d) => $d->remaining()),
                'outstanding' => (int) $lease->dues->sum(fn ($d) => $d->remaining()),
            ])
            // Un bail terminé ne reste dans la liste que s'il y a encore de l'argent à recevoir.
            ->filter(fn ($row) => $row->lease->status === LeaseStatus::Active || $row->outstanding > 0)
            ->sortBy([['owed', 'desc'], ['outstanding', 'desc'], fn ($a, $b) => strcasecmp($a->lease->tenant->name, $b->lease->tenant->name)])
            ->values();

        return view('livewire.collect', ['rows' => $rows]);
    }
}
