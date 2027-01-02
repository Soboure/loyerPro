<div>
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-semibold">Mes biens</h1>
        @can('create', App\Models\Property::class)
            <x-ui.button type="button" wire:click="$toggle('showForm')" :icon="$showForm ? 'x' : 'plus'" :variant="$showForm ? 'secondary' : 'primary'">{{ $showForm ? 'Annuler' : 'Ajouter un bien' }}</x-ui.button>
        @endcan
    </div>

    @if ($showForm)
        <form wire:submit="save" class="mb-8 grid gap-4 rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-200 sm:grid-cols-2">
            <x-ui.input label="Nom du bien" name="name" placeholder="Maison Akpakpa" />
            <x-ui.select label="Type" name="type" :options="$types" />
            <div>
                <x-ui.input label="Ville" name="city" list="cities" />
                <datalist id="cities">
                    @foreach ($cities as $c)<option value="{{ $c }}">@endforeach
                </datalist>
            </div>
            <x-ui.input label="Quartier" name="district" placeholder="Akpakpa" />
            <div class="sm:col-span-2">
                <x-ui.input label="Adresse ou repère (facultatif)" name="address" placeholder="Rue de la pharmacie, maison bleue" />
            </div>
            <div class="sm:col-span-2">
                <x-ui.button icon="check" class="w-full !min-h-12 !text-base sm:w-auto">Enregistrer</x-ui.button>
            </div>
        </form>
    @endif

    @forelse ($properties as $property)
        <a href="{{ route('properties.show', $property) }}" wire:navigate wire:key="property-{{ $property->id }}"
            class="mb-3 flex items-center justify-between gap-3 rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-200 hover:ring-forest-600">
            <div class="min-w-0">
                <p class="font-semibold">{{ $property->name }}</p>
                <p class="text-sm text-gray-500">{{ $property->type->label() }} · {{ collect([$property->district, $property->city])->filter()->join(', ') }}</p>
            </div>
            <div class="shrink-0 text-right text-sm">
                <p class="font-medium">{{ $property->units_count }} logement{{ $property->units_count > 1 ? 's' : '' }}</p>
                <p class="text-gray-500">{{ $property->occupied_count }} occupé{{ $property->occupied_count > 1 ? 's' : '' }}</p>
            </div>
            <x-ui.icon name="chevron-right" class="text-gray-400" />
        </a>
    @empty
        <p class="rounded-xl border-2 border-dashed border-gray-300 p-8 text-center text-gray-500">Aucun bien pour l'instant.</p>
    @endforelse
</div>
