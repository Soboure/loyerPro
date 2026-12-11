@props(['plan'])
<div class="flex flex-wrap items-center justify-between gap-3 rounded-xl bg-amber-50 p-4 ring-1 ring-amber-200">
    <p class="text-sm font-medium text-amber-900">🔒 Inclus dans le plan {{ $plan }}.</p>
    @if (auth()->user()?->isOwner())
        <a href="{{ route('billing') }}" wire:navigate class="rounded-xl bg-amber-600 px-4 py-2 text-sm font-semibold text-white hover:bg-amber-700">Voir les abonnements</a>
    @endif
</div>
