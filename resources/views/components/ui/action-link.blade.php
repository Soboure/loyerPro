@props(['href', 'icon', 'variant' => 'primary', 'size' => 'md'])

{{-- Gros bouton-lien avec icône : lisible même pour un utilisateur qui lit peu. --}}
@php
    $color = $variant === 'secondary'
        ? 'bg-white text-forest-800 ring-1 ring-forest-700 hover:bg-lime-50'
        : 'bg-action text-on-action hover:bg-action-hover';
    $sizing = $size === 'sm' ? 'min-h-11 px-3 py-2 text-sm gap-1.5' : 'min-h-12 px-5 py-3 text-base gap-2';
@endphp

<a href="{{ $href }}" wire:navigate {{ $attributes->merge(['class' => "inline-flex items-center justify-center rounded-xl font-semibold shadow-sm focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-lime-300 $color $sizing"]) }}>
    <x-ui.icon :name="$icon" @class(['h-6 w-6' => $size !== 'sm']) />
    <span>{{ $slot }}</span>
</a>
