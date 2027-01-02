<?php

namespace App\Livewire\Properties;

use App\Enums\PropertyType;
use App\Models\Property;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Liste des biens et ajout d'un bien. */
#[Title('Mes biens')]
class Index extends Component
{
    /** ?ajouter=1 : formulaire ouvert d'office (guide des premiers pas). */
    #[Url(as: 'ajouter', except: false)]
    public bool $showForm = false;

    public string $name = '';

    public string $city = '';

    public string $district = '';

    public string $address = '';

    public string $type = '';

    public function mount(): void
    {
        $this->authorize('viewAny', Property::class);
    }

    public function save(): void
    {
        $this->authorize('create', Property::class);

        $data = $this->validate([
            'name' => ['required', 'string', 'max:100'],
            'city' => ['required', 'string', 'max:100'],
            'district' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:255'],
            'type' => ['required', Rule::enum(PropertyType::class)],
        ]);

        $property = Property::create($data + ['owner_id' => auth()->id()]);

        session()->flash('status', "Bien « {$property->name} » créé. Ajoutez maintenant ses logements.");
        $this->redirectRoute('properties.show', $property, navigate: true);
    }

    public function render()
    {
        return view('livewire.properties.index', [
            'properties' => Property::withCount([
                'units',
                'units as occupied_count' => fn ($q) => $q->where('status', 'occupied'),
            ])->orderBy('name')->get(),
            'types' => collect(PropertyType::cases())->mapWithKeys(fn ($t) => [$t->value => $t->label()]),
            'cities' => ['Cotonou', 'Abomey-Calavi', 'Porto-Novo'],
        ]);
    }
}
