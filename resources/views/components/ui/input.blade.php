@props(['label', 'name', 'type' => 'text', 'hint' => null])

<div>
    <label for="{{ $name }}" class="block text-sm font-medium text-gray-700">{{ $label }}</label>
    <input id="{{ $name }}" type="{{ $type }}" wire:model="{{ $name }}"
        {{ $attributes->merge(['class' => 'mt-1 block w-full min-h-12 rounded-lg border border-gray-300 px-3 py-2 shadow-sm focus:border-forest-600 focus:ring-1 focus:ring-lime-400 focus:outline-none']) }}>
    @if ($hint)
        <p class="mt-1 text-xs text-gray-500">{{ $hint }}</p>
    @endif
    @error($name)
        <p class="mt-1 text-sm text-late">{{ $message }}</p>
    @enderror
</div>
