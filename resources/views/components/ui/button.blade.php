@props(['variant' => 'primary', 'icon' => null])

@php
    $classes = match ($variant) {
        'secondary' => 'bg-white text-forest-800 border border-forest-200 hover:bg-lime-50',
        'danger' => 'bg-red-600 text-white hover:bg-red-700',
        default => 'bg-action text-on-action hover:bg-action-hover',
    };
@endphp

<button {{ $attributes->merge(['type' => 'submit', 'class' => "inline-flex items-center justify-center gap-2 min-h-11 rounded-lg px-4 py-2 text-sm font-semibold shadow-sm focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-lime-300 disabled:opacity-50 $classes"]) }}
    wire:loading.attr="disabled">
    @if ($icon)<x-ui.icon :name="$icon" />@endif
    {{ $slot }}
</button>
