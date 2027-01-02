@php($f = fn ($n) => \App\Support\Format::amount($n))
<div class="space-y-6">
    <h1 class="text-2xl font-semibold">Abonnement</h1>

    @if ($paymentInProgress)
        {{-- Contrôle à l'ouverture, toutes les 5 secondes, et dès que le client revient sur cette page. --}}
        <div wire:init="checkPayment" wire:poll.5s="checkPayment" x-on:visibilitychange.document="document.hidden || $wire.checkPayment()"
            class="flex items-center gap-3 rounded-xl bg-amber-50 p-4 text-amber-900 ring-1 ring-amber-200" role="status">
            <span class="h-6 w-6 shrink-0 animate-spin rounded-full border-4 border-amber-200 border-t-amber-700"></span>
            <p><strong>Vous avez déjà payé ?</strong> Attendez ici : la confirmation s'affiche toute seule.</p>
        </div>
    @endif

    <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-200">
        <p class="text-sm text-gray-500">Votre plan</p>
        <p class="text-2xl font-bold text-forest-700">{{ $plan->label() }}</p>
        @if ($current)
            <p class="text-sm text-gray-600">Valable jusqu'au {{ $current->expires_at->translatedFormat('j F Y') }}</p>
        @else
            <p class="text-sm text-gray-600">Gratuit · {{ App\Services\Billing\Plans::FREE_UNITS }} logements maximum</p>
        @endif
        <p class="mt-1 text-sm text-gray-500">Vous avez {{ $units }} logement(s).</p>
        @if (! $canAddUnit)
            <p class="mt-3 rounded-lg bg-amber-50 p-3 text-sm text-amber-900 ring-1 ring-amber-200">
                @if ($units > $maxUnits)
                    Vos {{ $units }} logements sont conservés. Pour en ajouter un autre, passez au plan {{ $suggested->label() }}.
                @else
                    Limite de votre plan atteinte. Pour ajouter un logement, passez au plan {{ $suggested->label() }}.
                @endif
            </p>
        @endif
        @error('plan')<p class="mt-3 rounded-lg bg-red-50 p-3 text-sm text-red-800 ring-1 ring-red-200">{{ $message }}</p>@enderror
    </div>

    <div class="flex justify-center gap-2">
        <button wire:click="$set('cycle', 'monthly')" @class(['min-h-11 rounded-full px-4 py-2 text-sm font-semibold sm:px-5', 'bg-forest-700 text-white' => $cycle === 'monthly', 'bg-white ring-1 ring-gray-300' => $cycle !== 'monthly'])>Par mois</button>
        <button wire:click="$set('cycle', 'yearly')" @class(['min-h-11 rounded-full px-4 py-2 text-sm font-semibold sm:px-5', 'bg-forest-700 text-white' => $cycle === 'yearly', 'bg-white ring-1 ring-gray-300' => $cycle !== 'yearly'])>Par an · 2 mois offerts</button>
    </div>

    <div class="grid items-start gap-5 pt-3 lg:grid-cols-3">
        @foreach ($offers as $key => $offer)
            @php($recommended = $key === App\Services\Billing\Plans::RECOMMENDED)
            <div wire:key="offer-{{ $key }}" @class(['relative rounded-2xl bg-white p-5', 'order-first shadow-lg ring-4 ring-lime-300 lg:order-none lg:-mt-3 lg:pb-8' => $recommended, 'shadow-sm ring-1 ring-gray-200' => ! $recommended])>
                @if ($recommended)<span class="absolute -top-3.5 left-1/2 -translate-x-1/2 whitespace-nowrap rounded-full bg-lime-300 px-3 py-1 text-xs font-extrabold text-forest-900">⭐ Le meilleur choix</span>@endif
                <div class="flex items-center justify-between"><p class="text-lg font-semibold">{{ $offer['plan']->label() }}</p>@if ($plan->value === $key)<span class="rounded-full bg-forest-100 px-2 py-0.5 text-xs font-semibold text-forest-900">Votre plan</span>@endif</div>
                <p class="text-sm text-gray-500">{{ $offer['tagline'] }}</p>
                <p class="my-2 text-3xl font-bold">{{ $f($offer['price']) }} F <span class="text-sm font-normal text-gray-500">/ {{ $cycle === 'yearly' ? 'an' : 'mois' }}</span></p>
                <ul class="mb-4 space-y-1.5 text-sm text-gray-700">
                    @foreach ($offer['points'] as $point)<li>✔ {{ $point }}</li>@endforeach
                    @foreach ($offer['missing'] as $point)<li class="text-gray-400"><span aria-hidden="true">✖</span><span class="sr-only">Non inclus :</span> {{ $point }}</li>@endforeach
                </ul>
                @if ($offer['fits'])
                    <button wire:click="subscribe('{{ $key }}')" wire:loading.attr="disabled" @class(['flex w-full items-center justify-center gap-2 rounded-2xl px-5 py-3 text-base font-semibold', 'bg-action text-on-action shadow hover:bg-action-hover' => $recommended, 'bg-white text-forest-800 ring-1 ring-forest-300 hover:bg-cream-dark' => ! $recommended])>
                        📲 {{ $plan->value === $key ? 'Renouveler' : 'Choisir' }} · Mobile Money
                    </button>
                @else
                    <p class="rounded-2xl bg-gray-100 px-5 py-3 text-center text-sm text-gray-600">Vous avez {{ $units }} logements : trop pour ce plan</p>
                @endif
            </div>
        @endforeach
    </div>

    @if ($history->isNotEmpty())
        <div class="overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-gray-200">
            <table class="table-stack w-full text-left text-sm">
                <thead class="bg-cream text-gray-500"><tr><th class="px-4 py-2">Date</th><th class="px-4 py-2">Plan</th><th class="px-4 py-2 text-right">Montant</th><th class="px-4 py-2">Statut</th></tr></thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach ($history as $s)
                        <tr wire:key="sub-{{ $s->id }}"><td class="cell-title px-4 py-2">{{ $s->created_at->format('d/m/Y') }}</td><td data-label="Plan" class="px-4 py-2">{{ $s->plan->label() }} · {{ $s->billing_cycle->label() }}</td><td data-label="Montant" class="px-4 py-2 text-right tabular-nums">{{ $f($s->amount) }} F</td><td data-label="Statut" class="px-4 py-2">{{ $s->status->label() }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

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
