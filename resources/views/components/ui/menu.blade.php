@props(['label' => 'Options'])

{{--
    Actions rares d'un écran ou d'une ligne (modifier, supprimer…), pour ne laisser visible que l'action principale.
    Téléphone : panneau qui monte du bas, comme le menu « Plus ». Ordinateur : petit menu sous le bouton.
    Contenu : des <x-ui.menu-item>. Ne pas placer dans un parent « overflow-hidden ».
--}}
<div x-data="{ open: false }" x-on:keydown.escape.window="open = false" x-on:click.outside="open = false" {{ $attributes->merge(['class' => 'relative']) }}>
    <button type="button" x-on:click="open = ! open" x-bind:aria-expanded="open"
        class="inline-flex min-h-11 w-full items-center justify-center gap-1 rounded-xl bg-white px-3 text-sm font-semibold text-gray-700 ring-1 ring-gray-300 hover:bg-cream-dark focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-lime-300">
        <x-ui.icon name="dots-vertical" /> {{ $label }}
    </button>
    <div x-cloak x-show="open" x-on:click="open = false" class="fixed inset-0 z-50 bg-forest-950/50 sm:hidden"></div>
    <div x-cloak x-show="open" x-on:click="open = false" x-transition.opacity.duration.150ms
        class="fixed inset-x-0 bottom-0 z-50 space-y-1 rounded-t-3xl bg-white p-4 pb-[calc(1rem+env(safe-area-inset-bottom))] text-left shadow-2xl sm:absolute sm:inset-x-auto sm:bottom-auto sm:right-0 sm:top-full sm:z-30 sm:mt-2 sm:w-64 sm:rounded-2xl sm:p-2 sm:ring-1 sm:ring-gray-200">
        {{ $slot }}
        <button type="button" class="flex min-h-12 w-full items-center justify-center rounded-xl bg-cream text-base font-semibold text-gray-700 sm:hidden">Fermer</button>
    </div>
</div>
