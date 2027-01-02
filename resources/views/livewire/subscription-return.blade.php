@php($button = 'flex min-h-14 w-full items-center justify-center gap-2 rounded-2xl bg-action px-5 py-4 text-lg font-semibold text-on-action shadow hover:bg-action-hover')
<div class="space-y-5 text-center" role="status">
    @if ($paid)
        <div class="mx-auto flex h-24 w-24 items-center justify-center rounded-full bg-paid-soft ring-4 ring-paid/40">
            <x-ui.icon name="check" class="h-14 w-14 text-paid-dark" />
        </div>
        <div>
            <h1 class="text-2xl font-bold">Paiement réussi</h1>
            <p class="mt-2 text-lg">Votre abonnement <strong>{{ $subscription->plan->label() }}</strong> est actif.</p>
        </div>
        <p class="rounded-xl bg-cream p-4 text-gray-700">
            {{ \App\Support\Format::amount($subscription->amount) }} F payés<br>
            Valable jusqu'au <strong>{{ $subscription->expires_at->translatedFormat('j F Y') }}</strong>
        </p>
        <a href="{{ route('dashboard') }}" class="{{ $button }}"><x-ui.icon name="home-key" /> Continuer</a>
    @elseif ($waiting && $polling)
        {{-- Premier contrôle dès l'ouverture, puis toutes les 4 secondes. --}}
        <div wire:init="check" wire:poll.4s="check" x-on:visibilitychange.document="document.hidden || $wire.check()" class="space-y-5">
            <div class="mx-auto h-16 w-16 animate-spin rounded-full border-4 border-gray-200 border-t-forest-700"></div>
            @if ($onPhone)
                <div>
                    <h1 class="text-2xl font-bold">Regardez votre téléphone</h1>
                    <p class="mt-2 text-lg">Tapez votre <strong>code secret</strong> Mobile Money pour payer <strong>{{ \App\Support\Format::amount($subscription->amount) }} F</strong>.</p>
                    @if ($instructions)<p class="mt-3 rounded-xl bg-amber-50 p-3 text-amber-900 ring-1 ring-amber-200">{{ $instructions }}</p>@endif
                    <p class="mt-3 text-gray-600">Ensuite, revenez ici : la confirmation s'affiche toute seule.</p>
                </div>
            @else
                <div>
                    <h1 class="text-2xl font-bold">Nous vérifions votre paiement</h1>
                    <p class="mt-2 text-gray-600">Quelques secondes. Gardez cette page ouverte.</p>
                </div>
            @endif
        </div>
    @elseif ($waiting)
        <x-ui.icon name="clock" class="mx-auto h-16 w-16 text-amber-600" />
        <div>
            <h1 class="text-2xl font-bold">Paiement pas encore confirmé</h1>
            <p class="mt-2 text-gray-600">Si l'argent est parti, <strong>ne payez pas une deuxième fois</strong>. Votre abonnement s'activera tout seul.</p>
        </div>
        <button type="button" wire:click="checkAgain" wire:loading.attr="disabled" class="{{ $button }}">Vérifier à nouveau</button>
    @else
        <x-ui.icon name="x" class="mx-auto h-16 w-16 text-late" />
        <div>
            <h1 class="text-2xl font-bold">Paiement non validé</h1>
            <p class="mt-2 text-gray-600">Votre abonnement n'est pas activé. Vérifiez votre solde Mobile Money, puis réessayez.</p>
        </div>
        <a href="{{ route('billing') }}" class="{{ $button }}">Réessayer</a>
    @endif
</div>
