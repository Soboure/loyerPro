@props(['label', 'name', 'options' => [], 'live' => false, 'placeholder' => 'Choisir…'])

<div>
    <label for="{{ $name }}" class="block text-sm font-medium text-gray-700">{{ $label }}</label>
    <select id="{{ $name }}" wire:model{{ $live ? '.live' : '' }}="{{ $name }}"
        {{ $attributes->merge(['class' => 'mt-1 block w-full rounded-lg border border-gray-300 min-h-12 bg-white px-3 py-2 shadow-sm focus:border-forest-600 focus:ring-1 focus:ring-lime-400 focus:outline-none']) }}>
        @if ($placeholder)
            <option value="">{{ $placeholder }}</option>
        @endif
        @foreach ($options as $value => $text)
            <option value="{{ $value }}">{{ $text }}</option>
        @endforeach
    </select>
    @error($name)
        <p class="mt-1 text-sm text-late">{{ $message }}</p>
    @enderror
</div>
