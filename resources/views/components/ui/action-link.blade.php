@props(['href', 'icon', 'variant' => 'primary', 'size' => 'md'])

{{-- Gros bouton-lien avec icône : lisible même pour un utilisateur qui lit peu. --}}
@php
    $color = $variant === 'secondary'
        ? 'bg-white text-emerald-800 ring-1 ring-emerald-700 hover:bg-emerald-50'
        : 'bg-emerald-700 text-white hover:bg-emerald-800';
    $sizing = $size === 'sm' ? 'px-3 py-2 text-sm gap-1.5' : 'px-5 py-3 text-base gap-2';
@endphp

<a href="{{ $href }}" wire:navigate {{ $attributes->merge(['class' => "inline-flex items-center justify-center rounded-xl font-semibold shadow-sm $color $sizing"]) }}>
    <x-ui.icon :name="$icon" @class(['h-6 w-6' => $size !== 'sm']) />
    <span>{{ $slot }}</span>
</a>
