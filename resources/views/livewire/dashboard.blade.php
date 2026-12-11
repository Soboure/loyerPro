<div>
    <h1 class="mb-6 text-2xl font-semibold">Bonjour {{ auth()->user()->name }}</h1>

    <div class="grid gap-4 sm:grid-cols-3">
        <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-200">
            <p class="text-sm text-gray-500">Biens</p>
            <p class="mt-1 text-3xl font-semibold">{{ $propertiesCount }}</p>
        </div>
        <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-200">
            <p class="text-sm text-gray-500">Logements</p>
            <p class="mt-1 text-3xl font-semibold">{{ $unitsCount }}</p>
        </div>
        <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-200">
            <p class="text-sm text-gray-500">Occupés / libres</p>
            <p class="mt-1 text-3xl font-semibold">{{ $occupiedCount }} <span class="text-lg text-gray-400">/ {{ $unitsCount - $occupiedCount }}</span></p>
        </div>
    </div>

    @if ($propertiesCount === 0)
        <div class="mt-8 rounded-xl border-2 border-dashed border-gray-300 p-8 text-center">
            <p class="mb-4 text-gray-600">Commencez par ajouter votre premier bien et ses logements.</p>
            <a href="{{ route('properties.index') }}" wire:navigate class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">Ajouter un bien</a>
        </div>
    @endif
</div>
