@php($amount = \App\Support\Format::amount($price).' F')
<div class="mx-auto max-w-md">
    <x-ui.back :href="route('billing')">Abonnement</x-ui.back>

    <form wire:submit="pay" class="space-y-6 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-gray-200 sm:p-6">
        <div class="text-center">
            <h1 class="text-lg font-semibold">Abonnement {{ $planLabel }}</h1>
            <p class="mt-1 text-4xl font-bold">{{ $amount }}</p>
            <p class="text-gray-500">{{ $period }}</p>
        </div>

        <fieldset>
            <legend class="mb-2 text-base font-semibold">1. Votre réseau</legend>
            <div class="grid grid-cols-3 gap-2">
                @foreach ($networks as $code => $name)
                    <label class="flex min-h-16 cursor-pointer items-center justify-center rounded-xl bg-white text-lg font-bold ring-1 ring-gray-300 has-checked:bg-forest-700 has-checked:text-white has-checked:ring-4 has-checked:ring-lime-300 has-focus-visible:ring-4 has-focus-visible:ring-lime-300">
                        <input type="radio" wire:model="network" name="network" value="{{ $code }}" class="sr-only">{{ $name }}
                    </label>
                @endforeach
            </div>
            @error('network')<p class="mt-2 text-sm text-late">{{ $message }}</p>@enderror
        </fieldset>

        <div>
            <label for="phone" class="mb-2 block text-base font-semibold">2. Le numéro qui paie</label>
            <input id="phone" type="tel" inputmode="tel" autocomplete="tel" wire:model="phone" placeholder="01 97 00 00 00"
                class="block min-h-14 w-full rounded-xl border border-gray-300 px-4 text-xl tracking-wide focus:border-forest-600 focus:outline-none focus:ring-2 focus:ring-lime-400">
            @error('phone')<p class="mt-2 text-sm text-late">{{ $message }}</p>@enderror
        </div>

        @error('pay')<p class="rounded-xl bg-red-50 p-4 text-red-800 ring-1 ring-red-200" role="alert">{{ $message }}</p>@enderror

        <div class="space-y-3">
            <button type="submit" wire:loading.attr="disabled" wire:target="pay,otherWay"
                class="flex min-h-14 w-full items-center justify-center gap-2 rounded-2xl bg-action px-5 py-4 text-lg font-semibold text-on-action shadow hover:bg-action-hover disabled:opacity-60">
                <span wire:loading.remove wire:target="pay">Payer {{ $amount }}</span>
                <span wire:loading wire:target="pay">Un instant…</span>
            </button>
            <p class="text-center text-sm text-gray-600">Vous taperez votre code secret sur votre téléphone. LoyerPro ne le voit jamais.</p>
        </div>
    </form>

    <button type="button" wire:click="otherWay" wire:loading.attr="disabled" class="mt-3 min-h-11 w-full rounded-xl px-4 py-2 text-center font-semibold text-forest-700 underline">Carte bancaire ou autre pays</button>
</div>
