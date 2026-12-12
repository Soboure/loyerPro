@php($f = fn ($n) => number_format($n, 0, ',', ' ').' F')
<div>
    <h1 class="mb-4 text-2xl font-semibold sm:mb-6">Bonjour {{ auth()->user()->name }}</h1>

    <p class="mb-2 text-sm font-medium text-gray-500">{{ ucfirst(now()->translatedFormat('F Y')) }}</p>
    <div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
        <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-200 sm:p-5">
            <p class="text-sm text-gray-500">Attendu</p>
            <p class="mt-1 text-xl font-semibold tabular-nums sm:text-2xl">{{ $f($expected) }}</p>
        </div>
        <div class="rounded-xl border-l-4 border-lime-400 bg-white p-4 shadow-sm ring-1 ring-gray-200 sm:p-5">
            <p class="text-sm text-gray-500">Encaissé</p>
            <p class="mt-1 text-xl font-semibold tabular-nums text-paid-dark sm:text-2xl">{{ $f($collected) }}</p>
        </div>
        <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-200 sm:p-5">
            <p class="text-sm text-gray-500"><span class="sm:hidden">Recouvré</span><span class="hidden sm:inline">Taux de recouvrement</span></p>
            <p class="mt-1 text-xl font-semibold tabular-nums sm:text-2xl">{{ $rate === null ? '—' : $rate.' %' }}</p>
        </div>
        <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-200 sm:p-5">
            <p class="text-sm text-gray-500">Arriérés<span class="hidden sm:inline"> (tous mois)</span></p>
            <p @class(['mt-1 text-xl font-semibold tabular-nums sm:text-2xl', 'text-late' => $arrears > 0])>{{ $f($arrears) }}</p>
        </div>
    </div>

    <div class="mt-3 grid grid-cols-3 divide-x divide-gray-100 rounded-xl bg-white text-center shadow-sm ring-1 ring-gray-200 sm:mt-4">
        <a href="{{ route('properties.index') }}" wire:navigate class="px-2 py-3"><p class="text-lg font-semibold">{{ $propertiesCount }}</p><p class="text-xs text-gray-500">Biens</p></a>
        <a href="{{ route('properties.index') }}" wire:navigate class="px-2 py-3"><p class="text-lg font-semibold">{{ $unitsCount }}</p><p class="text-xs text-gray-500">Logements</p></a>
        <div class="px-2 py-3"><p class="text-lg font-semibold">{{ $occupiedCount }} / {{ $unitsCount - $occupiedCount }}</p><p class="text-xs text-gray-500">Occupés / libres</p></div>
    </div>

    @if ($pending->isNotEmpty())
        <h2 class="mt-8 mb-3 text-lg font-semibold">Paiements MoMo à confirmer</h2>
        <div class="space-y-2">
            @foreach ($pending as $payment)
                <a href="{{ route('leases.show', $payment->due->lease) }}" wire:navigate wire:key="pending-{{ $payment->id }}"
                    class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1 rounded-xl bg-amber-50 p-4 text-sm ring-1 ring-amber-200 hover:ring-amber-400">
                    <span><strong>{{ $payment->due->lease->tenant->name }}</strong> déclare {{ $f($payment->amount) }}</span>
                    <span class="font-medium text-amber-800">Vérifier et confirmer →</span>
                </a>
            @endforeach
        </div>
    @endif

    @if ($late->isNotEmpty())
        <h2 class="mt-8 mb-3 text-lg font-semibold">Retardataires</h2>
        {{-- Liste en cartes : lisible sur téléphone (le nom et le montant en premier, le bouton sur toute la largeur). --}}
        <ul class="divide-y divide-gray-100 overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-gray-200">
            @foreach ($late as $row)
                @php($months = $row->periods->map(fn ($p) => \Illuminate\Support\Carbon::createFromFormat('!Y-m', $p)->translatedFormat('F')))
                <li wire:key="late-{{ $row->lease->id }}" class="flex flex-wrap items-center gap-x-4 gap-y-3 px-4 py-3">
                    <div class="min-w-0 flex-1">
                        <a href="{{ route('leases.show', $row->lease) }}" wire:navigate class="block truncate font-semibold hover:underline">{{ $row->lease->tenant->name }}</a>
                        <p class="text-sm text-gray-500">
                            {{ $row->lease->unit->label }} ·
                            @if ($months->count() > 1)
                                <span class="font-medium text-late">{{ $months->count() }} mois</span> ({{ $months->join(', ') }})
                            @else
                                {{ \Illuminate\Support\Carbon::createFromFormat('!Y-m', $row->periods->first())->translatedFormat('F Y') }}
                            @endif
                        </p>
                    </div>
                    <p class="whitespace-nowrap text-right text-lg font-semibold tabular-nums text-late">{{ $f($row->total) }}</p>
                    @can('recordPayment', $row->lease)
                        <x-ui.action-link :href="route('leases.show', ['lease' => $row->lease, 'encaisser' => 1])" icon="cash" size="sm" class="w-full sm:w-auto">Encaisser</x-ui.action-link>
                    @endcan
                </li>
            @endforeach
        </ul>
    @endif

    @if ($propertiesCount === 0)
        <div class="mt-8 rounded-xl border-2 border-dashed border-gray-300 p-8 text-center">
            <p class="mb-4 text-gray-600">Commencez par ajouter votre premier bien et ses logements.</p>
            <a href="{{ route('properties.index') }}" wire:navigate class="inline-flex min-h-12 items-center rounded-xl bg-action px-5 text-base font-semibold text-on-action hover:bg-action-hover">Ajouter un bien</a>
        </div>
    @endif
</div>
