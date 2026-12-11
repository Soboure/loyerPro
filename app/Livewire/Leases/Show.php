<?php

namespace App\Livewire\Leases;

use App\Enums\LeaseStatus;
use App\Models\Lease;
use App\Services\Rent\LeaseManager;
use Carbon\CarbonImmutable;
use Livewire\Component;

class Show extends Component
{
    public Lease $lease;

    public bool $ending = false;

    public string $endDate = '';

    public function mount(Lease $lease): void
    {
        $this->authorize('view', $lease);
        $this->lease = $lease;
        $this->endDate = today()->toDateString();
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
        session()->flash('status', 'Bail terminé. Le logement est de nouveau libre.');
    }

    public function render()
    {
        $this->lease->load(['unit.property', 'tenant']);
        $dues = $this->lease->dues()->orderByDesc('period')->get();

        return view('livewire.leases.show', [
            'dues' => $dues,
            'balance' => $dues->where('due_date', '<=', today())->sum(fn ($d) => $d->remaining()),
        ])->title('Bail · '.$this->lease->tenant->name);
    }
}
