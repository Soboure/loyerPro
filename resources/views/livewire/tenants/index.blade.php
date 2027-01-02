@php($f = fn ($n) => \App\Support\Format::amount($n).' F')
<div>
    @if ($notice)<x-ui.notice :text="$notice" />@endif

    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-semibold">Locataires</h1>
        @if (! $showForm && auth()->user()->can('create', App\Models\Tenant::class))
            <x-ui.button type="button" wire:click="create" icon="user-plus" :variant="$tenants->isEmpty() && $search === '' ? 'primary' : 'secondary'">Ajouter</x-ui.button>
        @endif
    </div>

    @if ($showForm)
        <h2 class="mb-3 text-lg font-semibold">{{ $editingId ? 'Modifier le locataire' : 'Nouveau locataire' }}</h2>
        <form wire:submit="save" wire:key="tenant-form-{{ $editingId ?? 'new' }}" x-init="$nextTick(() => $el.scrollIntoView({ block: 'nearest', behavior: 'smooth' }))" class="scroll-mt-4 scroll-mb-28 mb-8 grid gap-4 rounded-xl bg-white p-5 shadow-sm ring-1 ring-forest-600 sm:grid-cols-2">
            <x-ui.input label="Nom complet" name="name" />
            <x-ui.input label="Numéro WhatsApp" name="phone" type="tel" hint="Ex. 01 97 00 00 00. Autre pays : commencez par +." />
            <div class="sm:col-span-2">
                <x-ui.input label="Notes (facultatif)" name="notes" />
            </div>
            <label class="flex items-start gap-2 text-sm text-gray-700 sm:col-span-2">
                <input type="checkbox" wire:model="whatsapp_opt_in" class="mt-0.5 h-5 w-5 shrink-0 rounded border-gray-300">
                <span>Le locataire accepte de recevoir ses rappels et ses reçus sur WhatsApp. Il pourra répondre STOP à tout moment.</span>
            </label>
            <div class="flex gap-2 sm:col-span-2">
                <x-ui.button icon="check" class="flex-1 sm:flex-none">{{ $editingId ? 'Enregistrer' : 'Ajouter' }}</x-ui.button>
                <x-ui.button type="button" variant="secondary" wire:click="cancel">Annuler</x-ui.button>
            </div>
        </form>
    @endif

    @if ($tenants->count() > 6 || $search !== '')
        <input type="search" wire:model.live.debounce.300ms="search" aria-label="Chercher un locataire" placeholder="Nom ou numéro…" enterkeyhint="search"
            class="mb-4 min-h-12 w-full rounded-xl border border-gray-300 bg-white px-4 text-base focus:border-forest-600 focus:outline-none">
    @endif

    <ul class="space-y-3">
        @forelse ($tenants as $tenant)
            @php($debt = $owed->get($tenant->id, 0))
            <li wire:key="tenant-{{ $tenant->id }}" class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-200 sm:flex sm:items-center sm:gap-4">
                <x-ui.row-link :href="route('tenants.show', $tenant)">
                    <span class="block text-base font-semibold">{{ $tenant->name }}</span>
                    <span class="block text-sm text-gray-500">{{ $tenant->leases->map(fn ($l) => $l->unit->label.' · '.$l->unit->property->name)->join(', ') ?: 'Aucun logement' }}</span>
                    @if ($debt > 0)
                        <span class="mt-1 block text-sm font-semibold text-late">Doit {{ $f($debt) }}</span>
                    @elseif ($tenant->leases->isNotEmpty())
                        <span class="mt-1 block text-sm font-semibold text-paid-dark">À jour</span>
                    @endif
                </x-ui.row-link>
                <div class="mt-3 flex flex-wrap gap-2 sm:mt-0 sm:justify-end">
                    @foreach ($tenant->leases as $lease)
                        @can('recordPayment', $lease)
                            {{-- Bouton plein si le locataire doit de l'argent, discret sinon. --}}
                            <x-ui.action-link :href="route('leases.show', ['lease' => $lease, 'encaisser' => 1])" icon="cash" size="sm" :variant="$debt > 0 ? 'primary' : 'secondary'" class="flex-1 sm:flex-none">Encaisser{{ $tenant->leases->count() > 1 ? ' · '.$lease->unit->label : '' }}</x-ui.action-link>
                        @endcan
                    @endforeach
                    @if ($tenant->leases->isEmpty() && auth()->user()->can('create', App\Models\Lease::class))
                        <x-ui.action-link :href="route('leases.create', ['locataire' => $tenant->id])" icon="home-key" size="sm" class="w-full sm:w-auto">Attribuer un logement</x-ui.action-link>
                    @endif
                    <x-ui.call-button :phone="$tenant->phone" />
                    @can('update', $tenant)
                        <x-ui.menu>
                            <x-ui.menu-item icon="pencil" wire:click="edit({{ $tenant->id }})">Modifier le locataire</x-ui.menu-item>
                            @if ($tenant->leases->isNotEmpty())
                                <x-ui.menu-item icon="home-key" :href="route('leases.create', ['locataire' => $tenant->id])">Attribuer un logement de plus</x-ui.menu-item>
                            @endif
                        </x-ui.menu>
                    @endcan
                </div>
            </li>
        @empty
            <li class="rounded-xl border-2 border-dashed border-gray-300 p-8 text-center text-gray-600">{{ $search !== '' ? "Aucun locataire trouvé pour « {$search} »." : 'Aucun locataire pour l\'instant.' }}</li>
        @endforelse
    </ul>
</div>
