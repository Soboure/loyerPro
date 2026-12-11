@php($f = fn ($n) => number_format($n, 0, ',', ' ').' F')
<div>
    <h1 class="mb-6 text-2xl font-semibold">Bonjour {{ auth()->user()->name }}</h1>

    <p class="mb-2 text-sm font-medium text-gray-500">{{ ucfirst(now()->translatedFormat('F Y')) }}</p>
    <div class="grid gap-4 sm:grid-cols-4">
        <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-200">
            <p class="text-sm text-gray-500">Attendu</p>
            <p class="mt-1 text-2xl font-semibold">{{ $f($expected) }}</p>
        </div>
        <div class="rounded-xl border-l-4 border-lime-400 bg-white p-5 shadow-sm ring-1 ring-gray-200">
            <p class="text-sm text-gray-500">Encaissé</p>
            <p class="mt-1 text-2xl font-semibold text-forest-700">{{ $f($collected) }}</p>
        </div>
        <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-200">
            <p class="text-sm text-gray-500">Taux de recouvrement</p>
            <p class="mt-1 text-2xl font-semibold">{{ $rate === null ? '—' : $rate.' %' }}</p>
        </div>
        <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-200">
            <p class="text-sm text-gray-500">Arriérés (tous mois)</p>
            <p @class(['mt-1 text-2xl font-semibold', 'text-red-600' => $arrears > 0])>{{ $f($arrears) }}</p>
        </div>
    </div>

    <div class="mt-4 grid gap-4 sm:grid-cols-3">
        <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-200 text-sm"><span class="text-gray-500">Biens :</span> <strong>{{ $propertiesCount }}</strong></div>
        <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-200 text-sm"><span class="text-gray-500">Logements :</span> <strong>{{ $unitsCount }}</strong></div>
        <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-200 text-sm"><span class="text-gray-500">Occupés / libres :</span> <strong>{{ $occupiedCount }} / {{ $unitsCount - $occupiedCount }}</strong></div>
    </div>

    @if ($pending->isNotEmpty())
        <h2 class="mt-8 mb-3 text-lg font-semibold">Paiements MoMo à confirmer</h2>
        <div class="space-y-2">
            @foreach ($pending as $payment)
                <a href="{{ route('leases.show', $payment->due->lease) }}" wire:navigate wire:key="pending-{{ $payment->id }}"
                    class="flex items-center justify-between rounded-xl bg-amber-50 p-4 text-sm ring-1 ring-amber-200 hover:ring-amber-400">
                    <span><strong>{{ $payment->due->lease->tenant->name }}</strong> déclare {{ $f($payment->amount) }}</span>
                    <span class="font-medium text-amber-800">Vérifier et confirmer →</span>
                </a>
            @endforeach
        </div>
    @endif

    @if ($late->isNotEmpty())
        <h2 class="mt-8 mb-3 text-lg font-semibold">Retardataires</h2>
        <div class="overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-gray-200">
            <table class="w-full text-left text-sm">
                <tbody class="divide-y divide-gray-100">
                    @foreach ($late as $due)
                        <tr wire:key="late-{{ $due->id }}">
                            <td class="px-4 py-3 font-medium"><a href="{{ route('leases.show', $due->lease) }}" wire:navigate class="hover:underline">{{ $due->lease->tenant->name }}</a></td>
                            <td class="px-4 py-3 text-gray-600">{{ $due->lease->unit->label }}</td>
                            <td class="px-4 py-3 text-gray-600">{{ \Illuminate\Support\Carbon::createFromFormat('!Y-m', $due->period)->translatedFormat('F Y') }}</td>
                            <td class="px-4 py-3 text-right font-medium text-red-600">{{ $f($due->remaining()) }}</td>
                            <td class="px-4 py-3 text-right">
                                @can('recordPayment', $due->lease)
                                    <x-ui.action-link :href="route('leases.show', ['lease' => $due->lease, 'encaisser' => 1])" icon="cash" size="sm">Encaisser</x-ui.action-link>
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    @if ($propertiesCount === 0)
        <div class="mt-8 rounded-xl border-2 border-dashed border-gray-300 p-8 text-center">
            <p class="mb-4 text-gray-600">Commencez par ajouter votre premier bien et ses logements.</p>
            <a href="{{ route('properties.index') }}" wire:navigate class="rounded-lg bg-forest-700 px-4 py-2 text-sm font-semibold text-white hover:bg-forest-800">Ajouter un bien</a>
        </div>
    @endif
</div>
