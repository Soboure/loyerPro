@props(['variant' => 'primary', 'icon' => null])

@php
    $classes = match ($variant) {
        'secondary' => 'bg-white text-gray-700 border border-gray-300 hover:bg-gray-50',
        'danger' => 'bg-red-600 text-white hover:bg-red-700',
        default => 'bg-emerald-700 text-white hover:bg-emerald-800',
    };
@endphp

<button {{ $attributes->merge(['type' => 'submit', 'class' => "inline-flex items-center justify-center gap-2 rounded-lg px-4 py-2 text-sm font-semibold shadow-sm disabled:opacity-50 $classes"]) }}
    wire:loading.attr="disabled">
    @if ($icon)<x-ui.icon :name="$icon" />@endif
    {{ $slot }}
</button>
