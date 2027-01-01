@php($f = fn ($n) => number_format($n, 0, ',', ' ').' F')
<div class="space-y-5">
    <div class="text-center">
        <p class="text-sm text-gray-500">{{ $lease->tenant->name }} · {{ $lease->unit->label }}, {{ $lease->unit->property->name }}</p>
        <p class="text-sm text-gray-500">Propriétaire : <strong>{{ $lease->owner->name }}</strong></p>
    </div>

    @if (! $due)
        <div class="rounded-2xl bg-lime-100 p-6 text-center ring-1 ring-lime-300">
            <x-ui.icon name="check" class="mx-auto h-12 w-12 text-forest-700" />
            <p class="mt-2 text-xl font-semibold text-forest-800">Tout est payé. Merci !</p>
        </div>
    @else
        <div class="rounded-2xl bg-cream p-5 text-center ring-1 ring-gray-200">
            <p class="text-sm text-gray-500">Loyer de {{ \Illuminate\Support\Carbon::createFromFormat('!Y-m', $due->period)->translatedFormat('F Y') }}</p>
            <p class="mt-1 text-4xl font-bold">{{ $f($due->remaining()) }}</p>
            @if ($totalDue > $due->remaining())
                <p class="mt-1 text-sm text-late">Total en retard : {{ $f($totalDue) }}</p>
            @endif
        </div>

        @if ($justPaid)
            <div class="rounded-2xl bg-lime-100 p-5 text-center ring-1 ring-lime-300">
                <p class="text-lg font-semibold text-forest-800">✅ Paiement reçu. Merci !</p>
                <p class="mt-1 text-sm text-forest-800">Votre quittance est plus bas, dans « Mes quittances ».</p>
            </div>
        @endif

        @if ($mode === 'sent' || $hasPending)
            <div class="rounded-2xl bg-amber-50 p-5 text-center ring-1 ring-amber-200">
                <p class="text-lg font-semibold text-amber-800">⏳ Paiement envoyé</p>
                <p class="mt-1 text-sm text-amber-800">Le propriétaire va confirmer. Vous recevrez votre quittance sur WhatsApp.</p>
            </div>
        @endif

        @if ($mode !== 'direct')
            <div class="space-y-3">
                @if ($online)
                    <button wire:click="payOnline" wire:loading.attr="disabled"
                        class="flex w-full items-center justify-center gap-3 rounded-2xl bg-action px-5 py-4 text-lg font-semibold text-on-action shadow hover:bg-action-hover">
                        <x-ui.icon name="cash" class="h-7 w-7" /> Payer avec Mobile Money
                    </button>
                    <p class="text-center text-xs text-gray-500">MTN MoMo · Moov Money</p>
                @endif
                <button wire:click="$set('mode', 'direct')"
                    class="flex w-full items-center justify-center gap-3 rounded-2xl bg-white px-5 py-4 text-lg font-semibold text-forest-800 shadow ring-2 ring-forest-700">
                    📲 J'envoie au numéro du propriétaire
                </button>
            </div>
        @else
            <div class="space-y-4 rounded-2xl bg-white p-5 ring-2 ring-forest-700">
                <p class="text-center text-sm text-gray-600">1. Envoyez l'argent par MoMo à ce numéro :</p>
                <div class="text-center" x-data="{ copied: false }">
                    <p class="text-3xl font-bold tracking-wide tabular-nums">{{ $momoNumber }}</p>
                    <button type="button" x-on:click="navigator.clipboard?.writeText(@js($momoNumber)); copied = true; setTimeout(() => copied = false, 2000)"
                        class="mt-2 inline-flex min-h-11 items-center gap-2 rounded-xl px-4 text-sm font-semibold text-forest-800 ring-1 ring-gray-300"
                        x-text="copied ? 'Numéro copié ✔' : 'Copier le numéro'">Copier le numéro</button>
                </div>
                <p class="text-center text-sm text-gray-600">2. Puis confirmez ici :</p>
                <form wire:submit="declareSent" class="space-y-3">
                    <x-ui.input label="Montant envoyé (F)" name="amount" type="number" min="1" inputmode="numeric" />
                    <x-ui.input label="Référence du SMS MoMo (facultatif)" name="reference" />
                    <button class="flex w-full items-center justify-center gap-2 rounded-2xl bg-action px-5 py-4 text-lg font-semibold text-on-action">
                        <x-ui.icon name="check" class="h-6 w-6" /> J'ai envoyé l'argent
                    </button>
                    <button type="button" wire:click="$set('mode', 'choose')" class="min-h-11 w-full py-2 text-sm text-gray-500">Retour</button>
                </form>
            </div>
        @endif
    @endif

    @if ($receipts->isNotEmpty())
        <div>
            <h2 class="mb-2 text-base font-semibold text-gray-800">Mes quittances</h2>
            <ul class="divide-y divide-gray-100 rounded-2xl bg-white ring-1 ring-gray-200">
                @foreach ($receipts as $r)
                    <li class="flex flex-wrap items-center justify-between gap-x-3 gap-y-2 p-4">
                        <div>
                            <p class="font-semibold">{{ ucfirst(\Illuminate\Support\Carbon::createFromFormat('!Y-m', $r['period'])->translatedFormat('F Y')) }}</p>
                            <p class="text-sm text-gray-500">{{ $f($r['amount']) }} payés</p>
                        </div>
                        <x-ui.receipt-button :href="$r['url']" :number="$r['number']" class="w-full" />
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    @script
    <script>
        $wire.on('open-kkiapay', ({ amount, key, sandbox, reference }) => {
            const start = () => {
                window.openKkiapayWidget({ amount, key, sandbox, position: 'center' });
                window.addSuccessListener(r => $wire.kkiapayDone(reference, r.transactionId));
            };
            if (window.openKkiapayWidget) return start();
            const s = document.createElement('script');
            s.src = 'https://cdn.kkiapay.me/k.js';
            s.onload = start;
            document.head.appendChild(s);
        });
    </script>
    @endscript
</div>
