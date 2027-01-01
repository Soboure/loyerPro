<div>
    <a href="{{ route('tenants.index') }}" wire:navigate class="text-sm text-gray-500 hover:underline">← Locataires</a>

    <div class="mt-2 mb-6 flex flex-wrap items-start justify-between gap-4 rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-200">
        <div>
            <h1 class="text-2xl font-semibold">{{ $tenant->name }}</h1>
            <p class="text-sm text-gray-500"><a href="tel:{{ $tenant->phone }}" class="underline decoration-dotted">{{ $tenant->phone }}</a> · WhatsApp : {{ $tenant->whatsapp_opt_in ? 'accepté' : 'non' }}</p>
            @if ($tenant->notes)<p class="mt-2 text-sm text-gray-600">{{ $tenant->notes }}</p>@endif
        </div>
        <div class="sm:text-right">
            <p class="text-sm text-gray-500">Reste dû à ce jour</p>
            <p @class(['text-2xl font-semibold', 'text-late' => $balance > 0, 'text-forest-700' => $balance === 0])>{{ \App\Support\Format::amount($balance) }} F</p>
        </div>
    </div>

    <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
        <h2 class="text-lg font-semibold">Baux</h2>
        @can('create', App\Models\Lease::class)
            <x-ui.action-link :href="route('leases.create', ['locataire' => $tenant->id])" icon="home-key">Attribuer un logement</x-ui.action-link>
        @endcan
    </div>
    <div class="mb-8 space-y-2">
        @forelse ($leases as $lease)
            <a href="{{ route('leases.show', $lease) }}" wire:navigate wire:key="lease-{{ $lease->id }}" class="flex items-center justify-between gap-3 rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-200 hover:ring-forest-600">
                <div class="min-w-0">
                    <p class="font-medium">{{ $lease->unit->label }} · {{ $lease->unit->property->name }}</p>
                    <p class="text-sm text-gray-500">Depuis le {{ $lease->start_date->format('d/m/Y') }}@if ($lease->end_date) · jusqu'au {{ $lease->end_date->format('d/m/Y') }}@endif</p>
                </div>
                <div class="shrink-0 text-right text-sm">
                    <p class="font-medium whitespace-nowrap">{{ \App\Support\Format::amount($lease->rent_amount) }} F / mois</p>
                    <p class="text-gray-500">{{ $lease->status->label() }}</p>
                </div>
            </a>
            @if ($lease->status === App\Enums\LeaseStatus::Active)
                @can('recordPayment', $lease)
                    <div class="-mt-1 mb-2 flex justify-end">
                        <x-ui.action-link :href="route('leases.show', ['lease' => $lease, 'encaisser' => 1])" icon="cash">Encaisser</x-ui.action-link>
                    </div>
                @endcan
            @endif
        @empty
            <p class="text-sm text-gray-500">Aucun bail.</p>
        @endforelse
    </div>

    <h2 class="mb-3 text-lg font-semibold">Historique des échéances</h2>
    <x-ui.dues-table :dues="$dues" show-unit />
</div>
