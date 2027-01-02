<div>
    @if ($notice)<x-ui.notice :text="$notice" />@endif
    <x-ui.back :href="route('properties.index')">Mes biens</x-ui.back>

    {{-- En-tête du bien --}}
    <div class="mb-6 rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-200">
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
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <h1 class="text-2xl font-semibold">{{ $property->name }}</h1>
                    <p class="text-sm text-gray-500">
                        {{ $property->type->label() }} · {{ collect([$property->district, $property->city])->filter()->join(', ') }}
                        @if ($property->address) · {{ $property->address }} @endif
                    </p>
                </div>
                @can('update', $property)
                    <x-ui.menu>
                        <x-ui.menu-item icon="pencil" wire:click="editProperty">Modifier le bien</x-ui.menu-item>
                        <x-ui.menu-item icon="trash" danger wire:click="deleteProperty" wire:confirm="Supprimer ce bien et tous ses logements ?">Supprimer le bien</x-ui.menu-item>
                    </x-ui.menu>
                @endcan
            </div>
            @error('property') <p class="mt-3 text-sm text-late">{{ $message }}</p> @enderror
        @endif
    </div>

    {{-- Logements --}}
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <h2 class="text-lg font-semibold">Logements ({{ $units->count() }})</h2>
        @if (! $showUnitForm && auth()->user()->can('update', $property))
            <x-ui.button type="button" wire:click="newUnit" icon="plus" :variant="$units->isEmpty() ? 'primary' : 'secondary'">Ajouter un logement</x-ui.button>
        @endif
    </div>

    @error('units') <p class="mb-3 text-sm text-late">{{ $message }}</p> @enderror

    @if ($showUnitForm)
        <form wire:submit="saveUnit" wire:key="unit-form-{{ $editingUnitId ?? 'new' }}" x-init="$nextTick(() => $el.scrollIntoView({ block: 'nearest', behavior: 'smooth' }))" class="scroll-mt-4 scroll-mb-28 mb-6 grid gap-4 rounded-xl bg-white p-5 shadow-sm ring-1 ring-forest-600 sm:grid-cols-2">
            <x-ui.input label="Nom du logement" name="label" placeholder="Chambre 1, Boutique A…" />
            <x-ui.select label="Type" name="unitType" :options="$unitTypes" />
            <x-ui.input label="Loyer mensuel (FCFA)" name="defaultRent" type="number" min="0" inputmode="numeric" />
            <div class="flex gap-2 sm:col-span-2">
                <x-ui.button>{{ $editingUnitId ? 'Enregistrer' : 'Ajouter' }}</x-ui.button>
                <x-ui.button type="button" variant="secondary" wire:click="$set('showUnitForm', false)">Annuler</x-ui.button>
            </div>
        </form>
    @endif

    <ul class="space-y-3">
        @forelse ($units as $unit)
            @php($lease = $unit->activeLease)
            <li wire:key="unit-{{ $unit->id }}" class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-200 sm:flex sm:items-center sm:gap-4">
                <x-ui.row-link :href="$lease ? route('leases.show', $lease) : null">
                    <span class="flex flex-wrap items-center gap-x-2 gap-y-1 text-base font-semibold">{{ $unit->label }}
                        <span @class([
                            'rounded-full px-2.5 py-1 text-xs font-semibold',
                            'bg-paid-soft text-paid-dark' => $unit->status === App\Enums\UnitStatus::Free,
                            'bg-gray-100 text-gray-700' => $unit->status === App\Enums\UnitStatus::Occupied,
                        ])>{{ $unit->status->label() }}</span>
                    </span>
                    <span class="block text-sm text-gray-500">{{ $unit->type->label() }} · {{ \App\Support\Format::amount($unit->default_rent) }} F par mois</span>
                    @if ($lease)<span class="mt-1 flex items-center gap-1.5 text-sm font-medium text-gray-800"><x-ui.icon name="users" class="h-4 w-4 text-gray-500" /> {{ $lease->tenant->name }}</span>@endif
                </x-ui.row-link>
                <div class="mt-3 flex gap-2 sm:mt-0">
                    @if ($lease)
                        @can('recordPayment', $lease)
                            <x-ui.action-link :href="route('leases.show', ['lease' => $lease, 'encaisser' => 1])" icon="cash" size="sm" class="flex-1 sm:flex-none">Encaisser</x-ui.action-link>
                        @endcan
                    @else
                        @can('create', App\Models\Lease::class)
                            <x-ui.action-link :href="route('leases.create', ['logement' => $unit->id])" icon="user-plus" size="sm" class="flex-1 sm:flex-none">Installer un locataire</x-ui.action-link>
                        @endcan
                    @endif
                    @can('update', $unit)
                        <x-ui.menu>
                            <x-ui.menu-item icon="pencil" wire:click="editUnit({{ $unit->id }})">Modifier le logement</x-ui.menu-item>
                            <x-ui.menu-item icon="trash" danger wire:click="deleteUnit({{ $unit->id }})" wire:confirm="Supprimer « {{ $unit->label }} » ?">Supprimer le logement</x-ui.menu-item>
                        </x-ui.menu>
                    @endcan
                </div>
            </li>
        @empty
            <li class="rounded-xl border-2 border-dashed border-gray-300 p-8 text-center text-gray-500">Aucun logement. Ajoutez la première chambre ou boutique.</li>
        @endforelse
    </ul>
</div>
