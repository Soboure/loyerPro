@props(['href'])

{{-- Retour à la page parente : toujours en haut à gauche, assez grand pour le pouce. --}}
<a href="{{ $href }}" wire:navigate {{ $attributes->merge(['class' => '-ml-2 mb-1 inline-flex min-h-11 max-w-full items-center gap-2 rounded-xl px-2 text-base font-semibold text-forest-700 hover:bg-cream-dark']) }}>
    <x-ui.icon name="arrow-left" /><span class="truncate">{{ $slot }}</span>
</a>
