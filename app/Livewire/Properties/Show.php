<?php

namespace App\Livewire\Properties;

use App\Enums\PropertyType;
use App\Enums\UnitType;
use App\Models\AuditLog;
use App\Models\Property;
use App\Services\Billing\Plans;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Component;

/** Fiche d'un bien : ses informations et ses logements. */
class Show extends Component
{
    public Property $property;

    /** Message de confirmation affiché après une action sur la page. */
    public ?string $notice = null;

    // Édition du bien
    public bool $editingProperty = false;

    public string $name = '';

    public string $city = '';

    public string $district = '';

    public string $address = '';

    public string $type = '';

    // Formulaire d'unité (création ou édition)
    public bool $showUnitForm = false;

    public ?int $editingUnitId = null;

    public string $label = '';

    public string $unitType = '';

    public string $defaultRent = '';

    public function mount(Property $property): void
    {
        $this->authorize('view', $property);
        $this->property = $property;

        // Bien tout neuf : la suite logique est d'ajouter son premier logement.
        if (Gate::allows('update', $property) && ! $property->units()->exists()) {
            $this->newUnit();
        }
    }

    public function editProperty(): void
    {
        $this->authorize('update', $this->property);
        $this->name = $this->property->name;
        $this->city = $this->property->city;
        $this->district = (string) $this->property->district;
        $this->address = (string) $this->property->address;
        $this->type = $this->property->type->value;
        $this->editingProperty = true;
    }

    public function updateProperty(): void
    {
        $this->authorize('update', $this->property);

        $this->property->update($this->validate([
            'name' => ['required', 'string', 'max:100'],
            'city' => ['required', 'string', 'max:100'],
            'district' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:255'],
            'type' => ['required', Rule::enum(PropertyType::class)],
        ]));

        $this->editingProperty = false;
        $this->notice = 'Bien modifié.';
    }

    public function deleteProperty(): void
    {
        $this->authorize('delete', $this->property);

        if ($this->property->units()->whereHas('leases')->exists()) {
            $this->addError('property', 'Ce bien a des logements avec des baux : impossible de le supprimer.');

            return;
        }

        AuditLog::record('property.deleted', $this->property, $this->property->only(['name', 'city']));
        $this->property->delete();

        session()->flash('status', 'Bien supprimé.');
        $this->redirectRoute('properties.index', navigate: true);
    }

    public function newUnit(): void
    {
        $this->authorize('update', $this->property);
        $this->reset(['editingUnitId', 'label', 'unitType', 'defaultRent']);
        $this->resetValidation();
        $this->showUnitForm = true;
    }

    public function editUnit(int $unitId): void
    {
        $unit = $this->property->units()->findOrFail($unitId);
        $this->authorize('update', $unit);

        $this->editingUnitId = $unit->id;
        $this->label = $unit->label;
        $this->unitType = $unit->type->value;
        $this->defaultRent = (string) $unit->default_rent;
        $this->resetValidation();
        $this->showUnitForm = true;
    }

    public function saveUnit(): void
    {
        $this->authorize('update', $this->property);

        $data = $this->validate([
            'label' => [
                'required', 'string', 'max:100',
                Rule::unique('units', 'label')->where('property_id', $this->property->id)->ignore($this->editingUnitId),
            ],
            'unitType' => ['required', Rule::enum(UnitType::class)],
            'defaultRent' => ['required', 'integer', 'min:0', 'max:100000000'],
        ], [], [
            'label' => 'nom du logement',
            'unitType' => 'type',
            'defaultRent' => 'loyer',
        ]);

        $attributes = [
            'label' => $data['label'],
            'type' => $data['unitType'],
            'default_rent' => (int) $data['defaultRent'],
        ];
        // Le statut libre / occupé suit les baux (LeaseManager), il ne se saisit plus à la main.

        if ($this->editingUnitId) {
            $this->property->units()->findOrFail($this->editingUnitId)->update($attributes);
        } else {
            if (! Plans::canAddUnit($this->property->owner_id)) {
                $ownerId = $this->property->owner_id;
                $plan = Plans::planFor($ownerId);
                $next = Plans::suggestedFor(Plans::unitsCount($ownerId) + 1);
                $this->addError('label', "Le plan {$plan->label()} est limité à ".Plans::MAX_UNITS[$plan->value]." logements. Passez au plan {$next->label()} dans « Abonnement ».");

                return;
            }
            $this->property->units()->create($attributes);
        }

        $this->notice = $this->editingUnitId ? 'Logement modifié.' : "« {$this->label} » ajouté.";
        $this->showUnitForm = false;
        $this->reset(['editingUnitId', 'label', 'unitType', 'defaultRent']);
    }

    public function deleteUnit(int $unitId): void
    {
        $unit = $this->property->units()->findOrFail($unitId);
        $this->authorize('delete', $unit);

        if ($unit->leases()->exists()) {
            $this->addError('units', "« {$unit->label} » a un historique de baux : impossible de le supprimer.");

            return;
        }

        AuditLog::record('unit.deleted', $unit, $unit->only(['label', 'property_id']));
        $unit->delete();
        $this->notice = "« {$unit->label} » supprimé.";
    }

    public function render()
    {
        return view('livewire.properties.show', [
            'units' => $this->property->units()->with('activeLease.tenant')->orderBy('label')->get(),
            'propertyTypes' => collect(PropertyType::cases())->mapWithKeys(fn ($t) => [$t->value => $t->label()]),
            'unitTypes' => collect(UnitType::cases())->mapWithKeys(fn ($t) => [$t->value => $t->label()]),
        ])->title($this->property->name);
    }
}
