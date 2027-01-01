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
                <th class="px-4 py-3 font-medium">Quittance</th>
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
                    @php($paid = $due->payments->filter(fn ($p) => $p->receipt))
                    <td class="cell-actions px-4 py-3">@if ($paid->isNotEmpty())<div class="flex flex-wrap gap-2">
                        @foreach ($paid as $payment)
                            {{-- Mois payé en plusieurs fois : une quittance par versement, distinguée par son montant. --}}
                            <x-ui.receipt-button :href="route('receipts.show', $payment->receipt)" :number="$payment->receipt->number" class="w-full sm:w-auto">{{ $paid->count() > 1 ? 'Quittance '.number_format($payment->amount, 0, ',', ' ').' F' : 'Voir la quittance' }}</x-ui.receipt-button>
                        @endforeach
                    </div>@endif</td>
                </tr>
            @empty
                <tr><td colspan="{{ $showUnit ? 7 : 6 }}" class="px-4 py-8 text-center text-gray-500">Aucune échéance.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
