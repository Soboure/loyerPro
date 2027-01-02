@php($f = fn ($n) => \App\Support\Format::amount($n).' F')
<div class="mx-auto max-w-2xl">
    <h1 class="text-2xl font-semibold">Qui vous a payé ?</h1>
    <p class="mt-1 mb-4 text-base text-gray-600">Touchez le nom du locataire.</p>

    @if ($rows->count() > 6 || $search !== '')
        <input type="search" wire:model.live.debounce.300ms="search" aria-label="Chercher un locataire" placeholder="Nom ou logement…" enterkeyhint="search"
            class="mb-4 min-h-12 w-full rounded-xl border border-gray-300 bg-white px-4 text-base focus:border-forest-600 focus:outline-none">
    @endif

    <ul class="space-y-2">
        @forelse ($rows as $row)
            <li wire:key="collect-{{ $row->lease->id }}">
                <a href="{{ route('leases.show', $row->outstanding > 0 ? ['lease' => $row->lease, 'encaisser' => 1] : $row->lease) }}" wire:navigate
                    class="flex min-h-18 items-center gap-3 rounded-xl bg-white px-4 py-3 shadow-sm ring-1 ring-gray-200 hover:ring-forest-600 active:bg-cream-dark">
                    <span class="min-w-0 flex-1">
                        <span class="block truncate text-base font-semibold">{{ $row->lease->tenant->name }}</span>
                        <span class="block truncate text-sm text-gray-500">{{ $row->lease->unit->label }} · {{ $row->lease->unit->property->name }}</span>
                    </span>
                    <span class="shrink-0 text-right">
                        @if ($row->owed > 0)
                            <span class="block text-lg font-semibold tabular-nums text-late">{{ $f($row->owed) }}</span>
                            <span class="block text-sm text-gray-500">à payer</span>
                        @elseif ($row->outstanding > 0)
                            <span class="block text-lg font-semibold tabular-nums">{{ $f($row->outstanding) }}</span>
                            <span class="block text-sm text-gray-500">à venir</span>
                        @else
                            <span class="block font-semibold text-paid-dark">Tout est payé</span>
                        @endif
                    </span>
                    <x-ui.icon name="chevron-right" class="text-gray-400" />
                </a>
            </li>
        @empty
            <li class="rounded-xl border-2 border-dashed border-gray-300 p-8 text-center text-gray-600">
                @if ($search !== '')
                    Aucun locataire trouvé pour « {{ $search }} ».
                @else
                    <p class="mb-4">Aucun locataire dans vos logements pour l'instant.</p>
                    @can('create', App\Models\Lease::class)
                        <x-ui.action-link :href="route('dashboard')" icon="arrow-right">Voir les étapes pour commencer</x-ui.action-link>
                    @endcan
                @endif
            </li>
        @endforelse
    </ul>
</div>
