<div>
    <a href="{{ route('properties.show', $lease->unit->property) }}" wire:navigate class="text-sm text-gray-500 hover:underline">← {{ $lease->unit->property->name }}</a>

    <div class="mt-2 mb-6 rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-200">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold">{{ $lease->unit->label }} · <a href="{{ route('tenants.show', $lease->tenant) }}" wire:navigate class="hover:underline">{{ $lease->tenant->name }}</a></h1>
                <p class="text-sm text-gray-500">{{ $lease->unit->property->name }} · {{ $lease->tenant->phone }}</p>
            </div>
            <span @class([
                'rounded-full px-3 py-1 text-sm font-medium',
                'bg-emerald-50 text-emerald-700' => $lease->status === App\Enums\LeaseStatus::Active,
                'bg-gray-100 text-gray-600' => $lease->status === App\Enums\LeaseStatus::Ended,
            ])>Bail {{ strtolower($lease->status->label()) }}</span>
        </div>

        <dl class="mt-5 grid grid-cols-2 gap-4 text-sm sm:grid-cols-5">
            <div><dt class="text-gray-500">Loyer</dt><dd class="font-semibold">{{ number_format($lease->rent_amount, 0, ',', ' ') }} F</dd></div>
            <div><dt class="text-gray-500">Échéance</dt><dd class="font-semibold">le {{ $lease->due_day }} du mois</dd></div>
            <div><dt class="text-gray-500">Caution</dt><dd class="font-semibold">{{ number_format($lease->deposit_amount, 0, ',', ' ') }} F</dd></div>
            <div><dt class="text-gray-500">Mois d'avance</dt><dd class="font-semibold">{{ $lease->advance_months }}</dd></div>
            <div><dt class="text-gray-500">Période</dt><dd class="font-semibold">{{ $lease->start_date->format('d/m/Y') }}@if ($lease->end_date) → {{ $lease->end_date->format('d/m/Y') }}@endif</dd></div>
        </dl>

        <div class="mt-5 flex flex-wrap items-center justify-between gap-3 border-t border-gray-100 pt-4">
            <p class="text-sm">Reste dû à ce jour :
                <strong @class(['text-red-600' => $balance > 0, 'text-emerald-700' => $balance === 0])>{{ number_format($balance, 0, ',', ' ') }} F</strong>
            </p>
            @if ($lease->status === App\Enums\LeaseStatus::Active)
                @can('update', $lease)
                    @if ($ending)
                        <form wire:submit="endLease" class="flex flex-wrap items-end gap-2">
                            <x-ui.input label="Date de sortie" name="endDate" type="date" />
                            <x-ui.button variant="danger">Confirmer</x-ui.button>
                            <x-ui.button type="button" variant="secondary" wire:click="$set('ending', false)">Annuler</x-ui.button>
                        </form>
                    @else
                        <x-ui.button type="button" variant="secondary" wire:click="$set('ending', true)">Terminer le bail</x-ui.button>
                    @endif
                @endcan
            @endif
        </div>
    </div>

    <h2 class="mb-3 text-lg font-semibold">Échéances</h2>
    <x-ui.dues-table :dues="$dues" />
</div>
