@props(['icon', 'href' => null, 'danger' => false])

@php
    $classes = 'flex min-h-12 w-full items-center gap-3 rounded-xl px-3 text-left text-base font-semibold sm:text-sm '
        .($danger ? 'text-late-dark hover:bg-late-soft' : 'text-gray-800 hover:bg-cream-dark');
@endphp

@if ($href)
    <a href="{{ $href }}" wire:navigate {{ $attributes->merge(['class' => $classes]) }}><x-ui.icon :name="$icon" /> {{ $slot }}</a>
@else
    <button {{ $attributes->merge(['type' => 'button', 'class' => $classes]) }}><x-ui.icon :name="$icon" /> {{ $slot }}</button>
@endif
