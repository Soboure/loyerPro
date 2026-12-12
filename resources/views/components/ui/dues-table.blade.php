@props(['dues', 'showUnit' => false])

<div class="overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-gray-200">
    <table class="table-stack w-full text-left text-sm">
        <thead class="bg-cream text-gray-500">
            <tr>
                <th class="px-4 py-3 font-medium">Mois</th>
                @if ($showUnit)<th class="px-4 py-3 font-medium">Logement</th>@endif
                <th class="px-4 py-3 font-medium">Échéance</th>
                <th class="px-4 py-3 text-right font-medium">Montant</th>
                <th class="px-4 py-3 text-right font-medium">Payé</th>
                <th class="px-4 py-3 font-medium">Statut</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            @forelse ($dues as $due)
                <tr wire:key="due-{{ $due->id }}">
                    <td class="cell-title px-4 py-3 font-medium">{{ \Illuminate\Support\Carbon::createFromFormat('!Y-m', $due->period)->translatedFormat('F Y') }}</td>
                    @if ($showUnit)<td data-label="Logement" class="px-4 py-3 text-gray-600">{{ $due->lease->unit->label }}</td>@endif
                    <td data-label="Échéance" class="px-4 py-3 text-gray-600">{{ $due->due_date->format('d/m/Y') }}</td>
                    <td data-label="Montant" class="px-4 py-3 text-right tabular-nums">{{ number_format($due->amount, 0, ',', ' ') }} F</td>
                    <td data-label="Payé" class="px-4 py-3 text-right tabular-nums">{{ number_format($due->amount_paid, 0, ',', ' ') }} F</td>
                    <td data-label="Statut" class="px-4 py-3"><x-ui.due-status :status="$due->status" /></td>
                </tr>
            @empty
                <tr><td colspan="{{ $showUnit ? 6 : 5 }}" class="px-4 py-8 text-center text-gray-500">Aucune échéance.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
