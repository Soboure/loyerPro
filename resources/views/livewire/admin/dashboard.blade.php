<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-semibold">🛠️ Back-office</h1>
        <a href="{{ route('admin.templates') }}" wire:navigate class="text-sm font-medium text-forest-700 hover:underline">Modèles WhatsApp →</a>
    </div>

    @if ($notice)
        <div class="flex items-center gap-2 rounded-xl bg-lime-100 px-4 py-3 font-medium text-forest-800 ring-1 ring-lime-300">
            <x-ui.icon name="check" class="h-6 w-6" /> {{ $notice }}
        </div>
    @endif

    <div class="grid grid-cols-2 gap-3 md:grid-cols-3">
        @foreach ($stats as $label => $value)
            <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-200">
                <p class="text-xs text-gray-500">{{ $label }}</p>
                <p class="text-2xl font-bold">{{ $value }}</p>
            </div>
        @endforeach
    </div>

    <div class="space-y-3">
        <input type="search" wire:model.live.debounce.300ms="search" placeholder="Rechercher un propriétaire (nom ou téléphone)" class="min-h-11 w-full rounded-lg border border-gray-300 bg-white px-3 py-2">
        <div class="overflow-x-auto rounded-xl bg-white shadow-sm ring-1 ring-gray-200">
            <table class="table-stack w-full text-left text-sm">
                <thead class="bg-cream text-gray-500">
                    <tr><th class="px-4 py-3">Propriétaire</th><th class="px-4 py-3">Logements</th><th class="px-4 py-3">Plan</th><th class="px-4 py-3">Inscrit le</th><th class="px-4 py-3">Offrir 1 mois</th></tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($owners as $owner)
                        @php($sub = $plans[$owner->id])
                        <tr wire:key="owner-{{ $owner->id }}">
                            <td class="cell-title px-4 py-3"><p class="font-medium">{{ $owner->name }}</p><p class="text-xs text-gray-500">{{ $owner->phone }}</p></td>
                            <td data-label="Logements" class="px-4 py-3">{{ $unitCounts[$owner->id] ?? 0 }}</td>
                            <td data-label="Plan" class="px-4 py-3">{{ $sub?->plan->label() ?? 'Découverte' }} @if ($sub)<span class="text-xs text-gray-500">→ {{ $sub->expires_at->format('d/m/Y') }}</span>@endif</td>
                            <td data-label="Inscrit le" class="px-4 py-3 text-gray-600">{{ $owner->created_at->format('d/m/Y') }}</td>
                            <td data-label="Offrir 1 mois" class="px-4 py-3">
                                <div class="flex gap-2">
                                    <button wire:click="offer({{ $owner->id }}, 'essentiel')" wire:confirm="Offrir 1 mois Essentiel à {{ $owner->name }} ?" class="min-h-10 rounded-lg bg-white px-3 py-1 text-xs font-semibold ring-1 ring-gray-300 hover:bg-cream-dark">Essentiel</button>
                                    <button wire:click="offer({{ $owner->id }}, 'pro')" wire:confirm="Offrir 1 mois Pro à {{ $owner->name }} ?" class="min-h-10 rounded-lg bg-white px-3 py-1 text-xs font-semibold ring-1 ring-gray-300 hover:bg-cream-dark">Pro</button>
                                    <button wire:click="offer({{ $owner->id }}, 'premium')" wire:confirm="Offrir 1 mois Premium à {{ $owner->name }} ?" class="min-h-10 rounded-lg bg-white px-3 py-1 text-xs font-semibold ring-1 ring-gray-300 hover:bg-cream-dark">Premium</button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-8 text-center text-gray-500">Aucun propriétaire.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $owners->links() }}
    </div>

    <div>
        <h2 class="mb-3 text-lg font-semibold">Messages WhatsApp en échec</h2>
        <div class="overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-gray-200">
            <ul class="divide-y divide-gray-100 text-sm">
                @forelse ($failed as $n)
                    <li class="flex flex-wrap items-center justify-between gap-2 px-4 py-3" wire:key="failed-{{ $n->id }}">
                        <span>{{ $n->kind->label() }} → {{ $n->recipient_phone }} <span class="text-xs text-late">{{ $n->error }}</span> <span class="text-xs text-gray-400">({{ $n->attempts }} essai(s))</span></span>
                        <button wire:click="retry({{ $n->id }})" class="rounded-lg bg-white px-3 py-1 text-xs font-semibold ring-1 ring-gray-300">Renvoyer</button>
                    </li>
                @empty
                    <li class="px-4 py-6 text-center text-gray-500">Aucun échec 👍</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>
