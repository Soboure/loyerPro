@php($active = $leases->where('status', App\Enums\LeaseStatus::Active))
<div>
    <x-ui.back :href="route('tenants.index')">Locataires</x-ui.back>

    <div class="mb-8 rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-200">
        <div class="flex items-start justify-between gap-3">
            <div class="min-w-0">
                <h1 class="text-2xl font-semibold">{{ $tenant->name }}</h1>
                <p class="text-sm text-gray-500">{{ $tenant->phone }} · WhatsApp : {{ $tenant->whatsapp_opt_in ? 'accepté' : 'non' }}</p>
                @if ($tenant->notes)<p class="mt-2 text-sm text-gray-600">{{ $tenant->notes }}</p>@endif
            </div>
            @can('update', $tenant)
                <x-ui.menu>
                    <x-ui.menu-item icon="pencil" :href="route('tenants.index', ['modifier' => $tenant->id])">Modifier le locataire</x-ui.menu-item>
                    @if ($active->isNotEmpty())
                        <x-ui.menu-item icon="home-key" :href="route('leases.create', ['locataire' => $tenant->id])">Attribuer un logement de plus</x-ui.menu-item>
                    @endif
                </x-ui.menu>
            @endcan
        </div>

        <p class="mt-4 text-sm text-gray-500">Reste à payer aujourd'hui</p>
        <p @class(['text-3xl font-semibold tabular-nums', 'text-late' => $balance > 0, 'text-paid-dark' => $balance === 0])>{{ \App\Support\Format::amount($balance) }} F</p>

        <div class="mt-4 flex flex-wrap gap-2">
            @foreach ($active as $lease)
                @can('recordPayment', $lease)
                    <x-ui.action-link :href="route('leases.show', ['lease' => $lease, 'encaisser' => 1])" icon="cash" class="flex-1 sm:flex-none">Encaisser{{ $active->count() > 1 ? ' · '.$lease->unit->label : '' }}</x-ui.action-link>
                @endcan
            @endforeach
            @if ($active->isEmpty() && auth()->user()->can('create', App\Models\Lease::class))
                <x-ui.action-link :href="route('leases.create', ['locataire' => $tenant->id])" icon="home-key" class="flex-1 sm:flex-none">Attribuer un logement</x-ui.action-link>
            @endif
            <x-ui.call-button :phone="$tenant->phone" class="!min-h-12 !px-4 !text-base" />
        </div>
    </div>

    <h2 class="mb-3 text-lg font-semibold">{{ $leases->count() > 1 ? 'Ses logements' : 'Son logement' }}</h2>
    <div class="mb-8 space-y-2">
        @forelse ($leases as $lease)
            <a href="{{ route('leases.show', $lease) }}" wire:navigate wire:key="lease-{{ $lease->id }}" class="flex items-center gap-3 rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-200 hover:ring-forest-600 active:bg-cream-dark">
                <span class="min-w-0 flex-1">
                    <span class="block font-semibold">{{ $lease->unit->label }} · {{ $lease->unit->property->name }}</span>
                    <span class="block text-sm text-gray-500">{{ \App\Support\Format::amount($lease->rent_amount) }} F par mois · depuis le {{ $lease->start_date->format('d/m/Y') }}@if ($lease->end_date) jusqu'au {{ $lease->end_date->format('d/m/Y') }}@endif</span>
                </span>
                @if ($lease->status !== App\Enums\LeaseStatus::Active)<span class="rounded-full bg-gray-100 px-2.5 py-1 text-xs font-semibold text-gray-600">{{ $lease->status->label() }}</span>@endif
                <x-ui.icon name="chevron-right" class="text-gray-400" />
            </a>
        @empty
            <p class="text-sm text-gray-500">Aucun logement pour l'instant.</p>
        @endforelse
    </div>

    <h2 class="mb-3 text-lg font-semibold">Loyers mois par mois</h2>
    <x-ui.dues-table :dues="$dues" show-unit />
</div>
