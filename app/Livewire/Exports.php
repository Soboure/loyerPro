<?php

namespace App\Livewire;

use App\Services\Billing\Plans;
use App\Services\Exports\CollectionsExport;
use Carbon\CarbonImmutable;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Page Rapports : choix du mois et aperçu du total. */
#[Title('Rapports')]
class Exports extends Component
{
    public string $month = '';

    public function mount(): void
    {
        $this->month = now()->format('Y-m');
    }

    public function render(CollectionsExport $export)
    {
        $month = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $this->month) ? CarbonImmutable::createFromFormat('!Y-m', $this->month) : CarbonImmutable::today();
        $rows = $export->rows($month);

        return view('livewire.exports', [
            'months' => collect(range(0, 23))->mapWithKeys(fn ($i) => [
                now()->startOfMonth()->subMonths($i)->format('Y-m') => ucfirst(now()->startOfMonth()->subMonths($i)->translatedFormat('F Y')),
            ])->all(),
            'count' => $rows->count(),
            'locked' => ! Plans::userHas(auth()->user(), 'exports'),
            'total' => (int) $rows->sum(7),
        ]);
    }
}
