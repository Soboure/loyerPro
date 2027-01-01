<div class="mx-auto max-w-2xl space-y-6">
    <h1 class="text-2xl font-semibold">👥 Gestionnaires</h1>
    <p class="text-sm text-gray-600">Un proche ou un agent sur place peut encaisser les loyers pour vous. Il voit vos biens et vos locataires, mais ne peut rien supprimer.</p>

    @if ($notice)
        <div class="flex items-center gap-2 rounded-xl bg-lime-100 px-4 py-3 font-medium text-forest-800 ring-1 ring-lime-300">
            <x-ui.icon name="check" class="h-6 w-6" /> {{ $notice }}
        </div>
    @endif

    @if ($inviteLink)
        <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-200">
            <p class="mb-2 text-sm font-semibold">🔗 Lien pour votre gestionnaire</p>
            <x-ui.share-link :link="$inviteLink" :phone="$invitePhone"
                :text="'Bonjour, vous pouvez gérer mes loyers sur LoyerPro. Ouvrez ce lien pour commencer : '.$inviteLink" />
        </div>
    @endif

    @if ($locked)
        <x-ui.plan-lock plan="Pro" />
    @endif

    <form wire:submit="add" class="grid gap-4 rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-200 sm:grid-cols-2">
        <x-ui.input label="Nom" name="name" />
        <x-ui.input label="Téléphone" name="phone" type="tel" placeholder="01 97 00 00 00" />
        <div class="space-y-2 sm:col-span-2">
            @foreach ($labels as $key => $label)
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" value="{{ $key }}" wire:model="permissions" class="h-5 w-5 rounded border-gray-300"> {{ $label }}</label>
            @endforeach
        </div>
        <div class="sm:col-span-2"><x-ui.button icon="user-plus" class="!px-6 !py-3 !text-base">Ajouter le gestionnaire</x-ui.button></div>
    </form>

    <div class="space-y-3">
        @forelse ($accesses as $access)
            <div wire:key="access-{{ $access->id }}" class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-200">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <p class="font-semibold">{{ $access->manager->name }}</p>
                        <p class="text-sm text-gray-500">{{ $access->manager->phone }}</p>
                    </div>
                    <x-ui.button type="button" variant="secondary" icon="x" wire:click="revoke({{ $access->id }})" wire:confirm="Retirer l'accès de {{ $access->manager->name }} ?">Retirer</x-ui.button>
                </div>
                <div class="mt-3 flex flex-wrap gap-4">
                    @foreach ($labels as $key => $label)
                        <label class="flex items-center gap-2 text-sm"><input type="checkbox" @checked($access->allows($key)) wire:click="togglePermission({{ $access->id }}, '{{ $key }}')" class="h-5 w-5 rounded border-gray-300"> {{ $label }}</label>
                    @endforeach
                </div>
            </div>
        @empty
            <p class="rounded-xl bg-white p-6 text-center text-gray-500 ring-1 ring-gray-200">Aucun gestionnaire pour l'instant.</p>
        @endforelse
    </div>
</div>
