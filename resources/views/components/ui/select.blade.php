@props(['label', 'name', 'options' => [], 'live' => false])

<div>
    <label for="{{ $name }}" class="block text-sm font-medium text-gray-700">{{ $label }}</label>
    <select id="{{ $name }}" wire:model{{ $live ? '.live' : '' }}="{{ $name }}"
        {{ $attributes->merge(['class' => 'mt-1 block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 shadow-sm focus:border-emerald-600 focus:ring-1 focus:ring-emerald-600 focus:outline-none']) }}>
        <option value="">Choisir…</option>
        @foreach ($options as $value => $text)
            <option value="{{ $value }}">{{ $text }}</option>
        @endforeach
    </select>
    @error($name)
        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
    @enderror
</div>
