@props(['label', 'name', 'type' => 'text', 'hint' => null])

<div>
    <label for="{{ $name }}" class="block text-sm font-medium text-gray-700">{{ $label }}</label>
    <input id="{{ $name }}" type="{{ $type }}" wire:model="{{ $name }}"
        {{ $attributes->merge(['class' => 'mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2 shadow-sm focus:border-emerald-600 focus:ring-1 focus:ring-emerald-600 focus:outline-none']) }}>
    @if ($hint)
        <p class="mt-1 text-xs text-gray-500">{{ $hint }}</p>
    @endif
    @error($name)
        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
    @enderror
</div>
