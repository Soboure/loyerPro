@props(['dues', 'showUnit' => false])

{{-- Loyers mois par mois : une ligne courte par mois (statut à droite), le reçu juste dessous quand il existe. --}}
<ul class="divide-y divide-gray-100 overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-gray-200">
    @forelse ($dues as $due)
        @php($paid = $due->payments->filter(fn ($p) => $p->receipt))
        <li wire:key="due-{{ $due->id }}" class="flex flex-wrap items-center gap-x-4 gap-y-3 px-4 py-3">
            <div class="min-w-0 flex-1">
                <p class="font-semibold first-letter:uppercase">{{ \App\Support\Format::month($due->period) }}</p>
                <p class="text-sm text-gray-500">
                    @if ($showUnit){{ $due->lease->unit->label }} · @endif
                    @if ($due->amount_paid > 0 && $due->remaining() > 0)
                        {{ \App\Support\Format::amount($due->amount_paid) }} F payés sur {{ \App\Support\Format::amount($due->amount) }} F
                    @else
                        {{ \App\Support\Format::amount($due->amount) }} F
                    @endif
                    @if ($due->remaining() > 0) · avant le {{ $due->due_date->format('d/m/Y') }}@endif
                </p>
            </div>
            <x-ui.due-status :status="$due->status" />
            @if ($paid->isNotEmpty())
                <div class="flex w-full flex-wrap gap-2 sm:w-auto">
                    @foreach ($paid as $payment)
                        {{-- Mois payé en plusieurs fois : un reçu par versement, distingué par son montant. --}}
                        <x-ui.receipt-button :href="route('receipts.show', $payment->receipt)" :number="$payment->receipt->number" class="w-full sm:w-auto">{{ $paid->count() > 1 ? 'Reçu '.\App\Support\Format::amount($payment->amount).' F' : 'Voir le reçu' }}</x-ui.receipt-button>
                    @endforeach
                </div>
            @endif
        </li>
    @empty
        <li class="px-4 py-8 text-center text-gray-500">Aucun loyer pour l'instant.</li>
    @endforelse
</ul>
