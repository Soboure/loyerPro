<?php

namespace App\Livewire;

use App\Enums\UnitStatus;
use App\Models\Property;
use App\Models\Unit;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Tableau de bord')]
class Dashboard extends Component
{
    public function render()
    {
        // Les montants (attendu, encaissé, arriérés) arriveront avec la phase « Cœur du loyer ».
        return view('livewire.dashboard', [
            'propertiesCount' => Property::count(),
            'unitsCount' => Unit::count(),
            'occupiedCount' => Unit::where('status', UnitStatus::Occupied)->count(),
        ]);
    }
}
