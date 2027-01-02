@props(['href' => null])

{{-- Haut d'une fiche dans une liste : toute la zone ouvre le détail, la flèche le montre sans survol. --}}
@if ($href)
    <a href="{{ $href }}" wire:navigate {{ $attributes->merge(['class' => 'group -m-2 flex min-w-0 flex-1 items-center gap-3 rounded-xl p-2 hover:bg-cream-dark active:bg-cream-dark']) }}>
        <span class="min-w-0 flex-1">{{ $slot }}</span>
        <x-ui.icon name="chevron-right" class="text-gray-400" />
    </a>
@else
    <div {{ $attributes->merge(['class' => 'min-w-0 flex-1']) }}>{{ $slot }}</div>
@endif
