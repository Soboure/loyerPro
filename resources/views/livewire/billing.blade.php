@php($f = fn ($n) => number_format($n, 0, ',', ' '))
<div class="space-y-6">
    <h1 class="text-2xl font-semibold">⭐ Abonnement</h1>

    <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-200">
        <p class="text-sm text-gray-500">Votre plan</p>
        <p class="text-2xl font-bold text-forest-700">{{ $plan->label() }}</p>
        @if ($current)
            <p class="text-sm text-gray-600">Valable jusqu'au {{ $current->expires_at->translatedFormat('j F Y') }}</p>
        @else
            <p class="text-sm text-gray-600">Gratuit · {{ App\Services\Billing\Plans::FREE_UNITS }} logements maximum</p>
        @endif
        <p class="mt-1 text-sm text-gray-500">Vous avez {{ $units }} logement(s).</p>
        @if (! $current && $units >= App\Services\Billing\Plans::FREE_UNITS)
            <p class="mt-3 rounded-lg bg-amber-50 p-3 text-sm text-amber-900 ring-1 ring-amber-200">
                @if ($units > App\Services\Billing\Plans::FREE_UNITS)
                    Vos {{ $units }} logements sont conservés. Pour en ajouter un autre, passez au plan Essentiel.
                @else
                    Limite du plan gratuit atteinte. Pour ajouter un logement, passez au plan Essentiel.
                @endif
            </p>
        @endif
    </div>

    <div class="flex justify-center gap-2">
        <button wire:click="$set('cycle', 'monthly')" @class(['min-h-11 rounded-full px-4 py-2 text-sm font-semibold sm:px-5', 'bg-forest-700 text-white' => $cycle === 'monthly', 'bg-white ring-1 ring-gray-300' => $cycle !== 'monthly'])>Par mois</button>
        <button wire:click="$set('cycle', 'yearly')" @class(['min-h-11 rounded-full px-4 py-2 text-sm font-semibold sm:px-5', 'bg-forest-700 text-white' => $cycle === 'yearly', 'bg-white ring-1 ring-gray-300' => $cycle !== 'yearly'])>Par an · 2 mois offerts</button>
    </div>

    <div class="grid gap-4 md:grid-cols-3">
        <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-gray-200">
            <p class="text-lg font-semibold">Découverte</p>
            <p class="my-2 text-3xl font-bold">0 F</p>
            <ul class="space-y-1 text-sm text-gray-600">
                <li>✔ {{ App\Services\Billing\Plans::FREE_UNITS }} logements</li>
                <li>✔ MoMo direct + confirmation</li>
                <li>✔ Quittances WhatsApp</li>
                <li>✔ Tableau de bord</li>
            </ul>
        </div>

        @foreach (['essentiel' => ['Essentiel', ['Logements illimités', 'Rappels WhatsApp automatiques', 'Résumé mensuel', 'Exports PDF / Excel']], 'pro' => ['Pro', ['Tout Essentiel', 'Paiement en ligne FedaPay / KKiaPay', 'Gestionnaire délégué']]] as $key => [$label, $features])
            <div @class(['rounded-2xl bg-white p-5 shadow-sm', 'ring-2 ring-forest-600' => $plan->value === $key, 'ring-1 ring-gray-200' => $plan->value !== $key])>
                <div class="flex items-center justify-between"><p class="text-lg font-semibold">{{ $label }}</p>@if ($plan->value === $key)<span class="rounded-full bg-lime-300 px-2 py-0.5 text-xs font-semibold text-forest-900">Votre plan</span>@endif</div>
                <p class="my-2 text-3xl font-bold">{{ $f($prices[$key]) }} F <span class="text-sm font-normal text-gray-500">/ {{ $cycle === 'yearly' ? 'an' : 'mois' }}</span></p>
                <p class="mb-2 text-xs text-gray-500">{{ $f(App\Services\Billing\Plans::PRICING[$key]['per_unit']) }} F / logement / mois · minimum {{ $f(App\Services\Billing\Plans::PRICING[$key]['minimum']) }} F</p>
                <ul class="mb-4 space-y-1 text-sm text-gray-600">
                    @foreach ($features as $feature)<li>✔ {{ $feature }}</li>@endforeach
                </ul>
                <button wire:click="subscribe('{{ $key }}')" wire:loading.attr="disabled" class="flex w-full items-center justify-center gap-2 rounded-2xl bg-action px-5 py-3 text-base font-semibold text-on-action shadow hover:bg-action-hover">
                    📲 {{ $plan->value === $key ? 'Renouveler' : 'Choisir' }} · Mobile Money
                </button>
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
