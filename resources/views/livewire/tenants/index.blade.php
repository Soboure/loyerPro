<div>
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-semibold">Locataires</h1>
        <div class="flex w-full flex-col-reverse gap-2 sm:w-auto sm:flex-row">
            <input type="search" wire:model.live.debounce.300ms="search" placeholder="🔍 Nom ou numéro…" enterkeyhint="search"
                class="min-h-11 w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm focus:border-forest-600 focus:outline-none sm:w-56">
            @can('create', App\Models\Tenant::class)
                <x-ui.button type="button" wire:click="create" icon="user-plus">Ajouter un locataire</x-ui.button>
            @endcan
        </div>
    </div>

    @if ($showForm)
        <form wire:submit="save" class="mb-8 grid gap-4 rounded-xl bg-white p-5 shadow-sm ring-1 ring-forest-600 sm:grid-cols-2">
            <x-ui.input label="Nom complet" name="name" />
            <x-ui.input label="Numéro WhatsApp" name="phone" type="tel" hint="Ex. 01 97 00 00 00. Autre pays : commencez par +." />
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
        <table class="table-stack w-full text-left text-sm">
            <thead class="bg-cream text-gray-500">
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
                        <td class="cell-title px-4 py-3 font-medium">
                            <a href="{{ route('tenants.show', $tenant) }}" wire:navigate class="hover:text-forest-700 hover:underline">{{ $tenant->name }}</a>
                        </td>
                        <td data-label="Téléphone" class="px-4 py-3 text-gray-600"><a href="tel:{{ $tenant->phone }}" class="whitespace-nowrap hover:underline">{{ $tenant->phone }}</a></td>
                        <td data-label="Logement" class="px-4 py-3 text-gray-600">
                            @forelse ($tenant->leases as $lease)
                                <a href="{{ route('leases.show', $lease) }}" wire:navigate class="hover:underline">{{ $lease->unit->label }} · {{ $lease->unit->property->name }}</a>@if (! $loop->last), @endif
                            @empty
                                <span class="text-gray-400">Aucun logement</span>
                            @endforelse
                        </td>
                        <td data-label="WhatsApp" class="px-4 py-3">{{ $tenant->whatsapp_opt_in ? 'Oui' : 'Non' }}</td>
                        <td class="cell-actions px-4 py-3">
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
                                    <button wire:click="edit({{ $tenant->id }})" class="min-h-11 rounded-xl px-3 text-sm font-semibold text-gray-600 ring-1 ring-gray-300 hover:bg-cream-dark">Modifier</button>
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
