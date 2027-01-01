<?php

namespace App\Livewire\Tenants;

use App\Models\Due;
use App\Models\Tenant;
use Livewire\Component;

/** Fiche d'un locataire : ses baux, ses échéances et son solde. */
class Show extends Component
{
    public Tenant $tenant;

    public function mount(Tenant $tenant): void
    {
        $this->authorize('view', $tenant);
        $this->tenant = $tenant;
    }

    public function render()
    {
        $dues = Due::whereIn('lease_id', $this->tenant->leases()->select('id'))
            ->with(['lease.unit', 'payments.receipt'])
            ->orderByDesc('period')
            ->get();

        return view('livewire.tenants.show', [
            'leases' => $this->tenant->leases()->with('unit.property')->latest('start_date')->get(),
            'dues' => $dues,
            'balance' => $dues->where('due_date', '<=', today())->sum(fn ($d) => $d->remaining()),
        ])->title($this->tenant->name);
    }
}
