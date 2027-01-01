<div>
    <a href="{{ route('properties.index') }}" wire:navigate class="text-sm text-gray-500 hover:underline">← Mes biens</a>

    {{-- En-tête du bien --}}
    <div class="mt-2 mb-6 rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-200">
        @if ($editingProperty)
            <form wire:submit="updateProperty" class="grid gap-4 sm:grid-cols-2">
                <x-ui.input label="Nom du bien" name="name" />
                <x-ui.select label="Type" name="type" :options="$propertyTypes" />
                <x-ui.input label="Ville" name="city" />
                <x-ui.input label="Quartier" name="district" />
                <div class="sm:col-span-2"><x-ui.input label="Adresse ou repère" name="address" /></div>
                <div class="flex gap-2 sm:col-span-2">
                    <x-ui.button>Enregistrer</x-ui.button>
                    <x-ui.button type="button" variant="secondary" wire:click="$set('editingProperty', false)">Annuler</x-ui.button>
                </div>
            </form>
        @else
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h1 class="text-2xl font-semibold">{{ $property->name }}</h1>
                    <p class="text-sm text-gray-500">
                        {{ $property->type->label() }} · {{ collect([$property->district, $property->city])->filter()->join(', ') }}
                        @if ($property->address) · {{ $property->address }} @endif
                    </p>
                </div>
                @can('update', $property)
                    <div class="flex gap-2">
                        <x-ui.button type="button" variant="secondary" wire:click="editProperty">Modifier</x-ui.button>
                        <x-ui.button type="button" variant="danger" wire:click="deleteProperty"
                            wire:confirm="Supprimer ce bien et tous ses logements ?">Supprimer</x-ui.button>
                    </div>
                @endcan
            </div>
            @error('property') <p class="mt-3 text-sm text-late">{{ $message }}</p> @enderror
        @endif
    </div>

    {{-- Logements --}}
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <h2 class="text-lg font-semibold">Logements ({{ $units->count() }})</h2>
        @can('update', $property)
            <x-ui.button type="button" wire:click="newUnit" icon="plus">Ajouter un logement</x-ui.button>
        @endcan
    </div>

    @error('units') <p class="mb-3 text-sm text-late">{{ $message }}</p> @enderror

    @if ($showUnitForm)
        <form wire:submit="saveUnit" class="mb-6 grid gap-4 rounded-xl bg-white p-5 shadow-sm ring-1 ring-forest-600 sm:grid-cols-2">
            <x-ui.input label="Nom du logement" name="label" placeholder="Chambre 1, Boutique A…" />
            <x-ui.select label="Type" name="unitType" :options="$unitTypes" />
            <x-ui.input label="Loyer mensuel (FCFA)" name="defaultRent" type="number" min="0" inputmode="numeric" />
            <div class="flex gap-2 sm:col-span-2">
                <x-ui.button>{{ $editingUnitId ? 'Enregistrer' : 'Ajouter' }}</x-ui.button>
                <x-ui.button type="button" variant="secondary" wire:click="$set('showUnitForm', false)">Annuler</x-ui.button>
            </div>
        </form>
    @endif

    <div class="overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-gray-200">
        <table class="table-stack w-full text-left text-sm">
            <thead class="bg-cream text-gray-500">
                <tr>
                    <th class="px-4 py-3 font-medium">Logement</th>
                    <th class="px-4 py-3 font-medium">Type</th>
                    <th class="px-4 py-3 text-right font-medium">Loyer</th>
                    <th class="px-4 py-3 font-medium">Statut</th>
                    <th class="px-4 py-3 font-medium">Locataire</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($units as $unit)
                    <tr wire:key="unit-{{ $unit->id }}">
                        <td class="cell-title px-4 py-3 font-medium">{{ $unit->label }}</td>
                        <td data-label="Type" class="px-4 py-3 text-gray-600">{{ $unit->type->label() }}</td>
                        <td data-label="Loyer" class="px-4 py-3 text-right tabular-nums">{{ \App\Support\Format::amount($unit->default_rent) }} F</td>
                        <td data-label="Statut" class="px-4 py-3">
                            <span @class([
                                'rounded-full px-2 py-0.5 text-xs font-medium',
                                'bg-lime-100 text-forest-700' => $unit->status === App\Enums\UnitStatus::Free,
                                'bg-amber-50 text-amber-700' => $unit->status === App\Enums\UnitStatus::Occupied,
                            ])>{{ $unit->status->label() }}</span>
                        </td>
                        <td data-label="Locataire" class="px-4 py-3">
                            @if ($unit->activeLease)
                                <div class="flex flex-wrap items-center justify-end gap-2 sm:justify-start">
                                    <a href="{{ route('leases.show', $unit->activeLease) }}" wire:navigate class="text-gray-700 hover:underline">{{ $unit->activeLease->tenant->name }}</a>
                                    @can('recordPayment', $unit->activeLease)
                                        <x-ui.action-link :href="route('leases.show', ['lease' => $unit->activeLease, 'encaisser' => 1])" icon="cash" size="sm">Encaisser</x-ui.action-link>
                                    @endcan
                                </div>
                            @elseif (auth()->user()->can('create', App\Models\Lease::class))
                                <x-ui.action-link :href="route('leases.create', ['logement' => $unit->id])" icon="home-key" size="sm">Attribuer</x-ui.action-link>
                            @else
                                <span class="text-gray-400">—</span>
                            @endif
                        </td>
                        <td class="cell-actions px-4 py-3 text-right whitespace-nowrap">
                            @can('update', $unit)
                                <div class="flex justify-end gap-2">
                                    <button wire:click="editUnit({{ $unit->id }})" class="min-h-11 rounded-xl px-3 font-semibold text-forest-700 ring-1 ring-gray-300 hover:bg-cream-dark">Modifier</button>
                                    <button wire:click="deleteUnit({{ $unit->id }})" wire:confirm="Supprimer « {{ $unit->label }} » ?" class="min-h-11 rounded-xl px-3 font-semibold text-late ring-1 ring-late/30 hover:bg-late-soft">Supprimer</button>
                                </div>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-gray-500">Aucun logement. Ajoutez la première chambre ou boutique.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
