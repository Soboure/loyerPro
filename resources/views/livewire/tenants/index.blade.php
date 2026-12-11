<div>
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-semibold">Locataires</h1>
        <div class="flex gap-2">
            <input type="search" wire:model.live.debounce.300ms="search" placeholder="Nom ou numéro…"
                class="rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-emerald-600 focus:outline-none">
            @can('create', App\Models\Tenant::class)
                <x-ui.button type="button" wire:click="create" icon="user-plus">Ajouter un locataire</x-ui.button>
            @endcan
        </div>
    </div>

    @if ($showForm)
        <form wire:submit="save" class="mb-8 grid gap-4 rounded-xl bg-white p-5 shadow-sm ring-1 ring-emerald-600 sm:grid-cols-2">
            <x-ui.input label="Nom complet" name="name" />
            <x-ui.input label="Numéro WhatsApp" name="phone" type="tel" hint="Ex. 01 97 00 00 00" />
            <div class="sm:col-span-2">
                <x-ui.input label="Notes (facultatif)" name="notes" />
            </div>
            <label class="flex items-start gap-2 text-sm text-gray-700 sm:col-span-2">
                <input type="checkbox" wire:model="whatsapp_opt_in" class="mt-0.5 rounded border-gray-300">
                <span>Le locataire accepte de recevoir ses rappels et quittances sur WhatsApp. Il pourra répondre STOP à tout moment.</span>
            </label>
            <div class="flex gap-2 sm:col-span-2">
                <x-ui.button>{{ $editingId ? 'Enregistrer' : 'Ajouter' }}</x-ui.button>
                <x-ui.button type="button" variant="secondary" wire:click="$set('showForm', false)">Annuler</x-ui.button>
            </div>
        </form>
    @endif

    <div class="overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-gray-200">
        <table class="w-full text-left text-sm">
            <thead class="bg-gray-50 text-gray-500">
                <tr>
                    <th class="px-4 py-3 font-medium">Nom</th>
                    <th class="px-4 py-3 font-medium">Téléphone</th>
                    <th class="px-4 py-3 font-medium">Logement</th>
                    <th class="px-4 py-3 font-medium">WhatsApp</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($tenants as $tenant)
                    <tr wire:key="tenant-{{ $tenant->id }}">
                        <td class="px-4 py-3 font-medium">
                            <a href="{{ route('tenants.show', $tenant) }}" wire:navigate class="hover:text-emerald-700 hover:underline">{{ $tenant->name }}</a>
                        </td>
                        <td class="px-4 py-3 text-gray-600">{{ $tenant->phone }}</td>
                        <td class="px-4 py-3 text-gray-600">
                            @forelse ($tenant->leases as $lease)
                                <a href="{{ route('leases.show', $lease) }}" wire:navigate class="hover:underline">{{ $lease->unit->label }} · {{ $lease->unit->property->name }}</a>@if (! $loop->last), @endif
                            @empty
                                <span class="text-gray-400">Aucun logement</span>
                            @endforelse
                        </td>
                        <td class="px-4 py-3">{{ $tenant->whatsapp_opt_in ? 'Oui' : 'Non' }}</td>
                        <td class="px-4 py-3">
                            <div class="flex flex-wrap justify-end gap-2">
                                @foreach ($tenant->leases as $lease)
                                    @can('recordPayment', $lease)
                                        <x-ui.action-link :href="route('leases.show', ['lease' => $lease, 'encaisser' => 1])" icon="cash" size="sm">Encaisser</x-ui.action-link>
                                    @endcan
                                @endforeach
                                @can('create', App\Models\Lease::class)
                                    <x-ui.action-link :href="route('leases.create', ['locataire' => $tenant->id])" icon="home-key" size="sm" :variant="$tenant->leases->isEmpty() ? 'primary' : 'secondary'">Attribuer un logement</x-ui.action-link>
                                @endcan
                                @can('update', $tenant)
                                    <button wire:click="edit({{ $tenant->id }})" class="px-2 text-sm text-gray-600 hover:underline">Modifier</button>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-8 text-center text-gray-500">Aucun locataire. Ajoutez-en un, ou créez directement un bail depuis un logement libre.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
