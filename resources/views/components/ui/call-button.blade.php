@props(['phone'])

<a href="tel:{{ $phone }}" title="{{ $phone }}" {{ $attributes->merge(['class' => 'inline-flex min-h-11 items-center justify-center gap-1.5 rounded-xl bg-white px-3 text-sm font-semibold text-forest-800 ring-1 ring-gray-300 hover:bg-cream-dark']) }}><x-ui.icon name="call" /> Appeler</a>
