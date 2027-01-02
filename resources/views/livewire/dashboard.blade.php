@php($f = fn ($n) => \App\Support\Format::amount($n).' F')
<div>
    <h1 class="mb-4 text-2xl font-semibold sm:mb-6">Bonjour {{ auth()->user()->name }}</h1>

    {{-- Nouveau compte : les trois étapes dans l'ordre, une seule à faire à la fois. --}}
    @if ($starting)
        @php($steps = [
            ['done' => $propertiesCount > 0, 'label' => 'Ajoutez votre maison ou immeuble', 'button' => 'Ajouter un bien', 'icon' => 'building', 'href' => route('properties.index', ['ajouter' => 1])],
            ['done' => $unitsCount > 0, 'label' => 'Ajoutez les chambres ou boutiques', 'button' => 'Ajouter un logement', 'icon' => 'plus', 'href' => $firstProperty ? route('properties.show', $firstProperty) : null],
            ['done' => false, 'label' => 'Installez votre premier locataire', 'button' => 'Installer un locataire', 'icon' => 'user-plus', 'href' => route('leases.create')],
        ])
        @php($next = collect($steps)->search(fn ($step) => ! $step['done']))
        <h2 class="mb-3 text-lg font-semibold">Pour commencer</h2>
        <ol class="divide-y divide-gray-100 rounded-xl bg-white shadow-sm ring-1 ring-gray-200">
            @foreach ($steps as $i => $step)
                <li class="flex flex-wrap items-center gap-3 p-4" @if ($i === $next) aria-current="step" @endif>
                    <span @class(['grid h-9 w-9 shrink-0 place-items-center rounded-full font-bold', 'bg-paid-soft text-paid-dark' => $step['done'], 'bg-action text-on-action' => $i === $next, 'bg-gray-100 text-gray-500' => ! $step['done'] && $i !== $next])>
                        @if ($step['done'])<x-ui.icon name="check" /><span class="sr-only">Fait</span>@else{{ $i + 1 }}@endif
                    </span>
                    <span @class(['min-w-0 flex-1 text-base', 'font-semibold' => $i === $next, 'text-gray-500' => $i !== $next])>{{ $step['label'] }}</span>
                    @if ($i === $next)
                        <x-ui.action-link :href="$step['href']" :icon="$step['icon']" class="w-full sm:w-auto">{{ $step['button'] }}</x-ui.action-link>
                    @endif
                </li>
            @endforeach
        </ol>
    @endif

    {{-- Ce qui demande une action passe avant les chiffres. --}}
    @if ($pending->isNotEmpty())
        <h2 class="mb-3 text-lg font-semibold">Paiements MoMo à confirmer</h2>
        <div class="mb-6 space-y-2">
            @foreach ($pending as $payment)
                <a href="{{ route('leases.show', $payment->due->lease) }}" wire:navigate wire:key="pending-{{ $payment->id }}"
                    class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1 rounded-xl bg-amber-50 p-4 text-sm ring-1 ring-amber-200 hover:ring-amber-400">
                    <span><strong>{{ $payment->due->lease->tenant->name }}</strong> déclare {{ $f($payment->amount) }}</span>
                    <span class="font-medium text-amber-800">Vérifier et confirmer →</span>
                </a>
            @endforeach
        </div>
    @endif

    @unless ($starting)
        <section class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-200 sm:p-5">
            <h2 class="text-base font-semibold text-gray-600">Loyers de {{ now()->translatedFormat('F Y') }}</h2>
            <p class="mt-1 text-3xl font-semibold tabular-nums text-paid-dark">{{ $f($collected) }}</p>
            <p class="text-base text-gray-600">reçus sur <strong class="tabular-nums text-gray-900">{{ $f($expected) }}</strong></p>
            <div class="mt-3 h-3 overflow-hidden rounded-full bg-gray-100" role="progressbar" aria-label="Part des loyers reçus" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $rate ?? 0 }}">
                <div class="h-full rounded-full bg-paid" style="width: {{ $rate ?? 0 }}%"></div>
            </div>
        </section>
    @endunless

    @if ($late->isNotEmpty())
        <h2 class="mt-8 mb-3 flex items-baseline justify-between gap-3 text-lg font-semibold">En retard <span class="tabular-nums text-late">{{ $f($arrears) }}</span></h2>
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
                                {{ \App\Support\Format::month($row->periods->first()) }}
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
        @if ($lateCount > $late->count() && auth()->user()->canCollect())
            <x-ui.action-link :href="route('collect')" icon="users" variant="secondary" class="mt-3 w-full sm:w-auto">Voir les {{ $lateCount }} locataires en retard</x-ui.action-link>
        @endif
    @elseif (! $starting)
        <p class="mt-6 flex items-center gap-2 rounded-xl bg-paid-soft px-4 py-3 font-semibold text-paid-dark"><x-ui.icon name="check" /> Aucun loyer en retard.</p>
    @endif

    @unless ($starting)
        <div class="mt-8 grid grid-cols-3 divide-x divide-gray-100 rounded-xl bg-white text-center shadow-sm ring-1 ring-gray-200">
            <a href="{{ route('properties.index') }}" wire:navigate class="rounded-l-xl px-2 py-3 hover:bg-cream-dark"><p class="text-lg font-semibold">{{ $propertiesCount }}</p><p class="text-sm text-gray-500">Biens</p></a>
            <a href="{{ route('properties.index') }}" wire:navigate class="px-2 py-3 hover:bg-cream-dark"><p class="text-lg font-semibold">{{ $unitsCount }}</p><p class="text-sm text-gray-500">Logements</p></a>
            <a href="{{ route('properties.index') }}" wire:navigate class="rounded-r-xl px-2 py-3 hover:bg-cream-dark"><p class="text-lg font-semibold">{{ $unitsCount - $occupiedCount }}</p><p class="text-sm text-gray-500">Libres</p></a>
        </div>
    @endunless
</div>
