<div>
    @if ($notice)
        <x-ui.notice :text="$notice">
            @if ($newReceipts->isNotEmpty())
                @php($many = $newReceipts->count() > 1)
                @if (! $lease->tenant->whatsapp_opt_in)
                    <p class="mt-1 text-sm">{{ $lease->tenant->name }} n'a pas accepté WhatsApp : {{ $many ? 'les reçus ne lui sont pas envoyés' : 'le reçu ne lui est pas envoyé' }}.</p>
                @elseif (config('whatsapp.driver') === 'log')
                    <p class="mt-1 text-sm">Mode test : aucun message WhatsApp ne part vraiment. En service réel, {{ $many ? 'les reçus partent automatiquement' : 'le reçu part automatiquement' }} à {{ $lease->tenant->name }}.</p>
                @else
                    <p class="mt-1 text-sm">{{ $many ? 'Les reçus partent automatiquement' : 'Le reçu part automatiquement' }} à {{ $lease->tenant->name }} sur WhatsApp. Vous n'avez rien à envoyer.</p>
                @endif
                <div class="mt-3 flex flex-wrap gap-2">
                    @foreach ($newReceipts as $payment)
                        <x-ui.receipt-button :href="route('receipts.show', $payment->receipt)" :number="$payment->receipt->number" class="w-full sm:w-auto">{{ $many ? 'Reçu '.\App\Support\Format::month($payment->due->period) : 'Voir le reçu' }}</x-ui.receipt-button>
                    @endforeach
                </div>
            @endif
        </x-ui.notice>
    @endif
    <x-ui.back :href="route('tenants.show', $lease->tenant)">{{ $lease->tenant->name }}</x-ui.back>

    <div class="mb-6 rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-200">
        <div class="flex items-start justify-between gap-3">
            <div class="min-w-0">
                <h1 class="text-2xl font-semibold">{{ $lease->tenant->name }}</h1>
                <p class="text-sm text-gray-500">{{ $lease->unit->label }} · {{ $lease->unit->property->name }}</p>
                @if ($lease->status === App\Enums\LeaseStatus::Ended)
                    <p class="mt-2 inline-block rounded-full bg-gray-100 px-3 py-1 text-sm font-semibold text-gray-600">Bail terminé</p>
                @endif
            </div>
            @if ($lease->status === App\Enums\LeaseStatus::Active && auth()->user()->can('update', $lease))
                <x-ui.menu>
                    <x-ui.menu-item icon="building" :href="route('properties.show', $lease->unit->property)">Voir {{ $lease->unit->property->name }}</x-ui.menu-item>
                    <x-ui.menu-item icon="door-out" danger wire:click="$set('ending', true)">Terminer le bail</x-ui.menu-item>
                </x-ui.menu>
            @endif
        </div>

        @if ($ending)
            <form wire:submit="endLease" class="mt-4 space-y-4 rounded-xl bg-late-soft p-4 ring-1 ring-late/30">
                <p class="font-semibold">Le locataire quitte le logement ?</p>
                <x-ui.input label="Date de sortie" name="endDate" type="date" class="bg-white" />
                <div class="flex flex-wrap gap-2">
                    <x-ui.button variant="danger" icon="door-out">Terminer le bail</x-ui.button>
                    <x-ui.button type="button" variant="secondary" wire:click="$set('ending', false)">Annuler</x-ui.button>
                </div>
            </form>
        @endif

        <p class="mt-4 text-sm text-gray-500">Reste à payer aujourd'hui</p>
        <p @class(['text-3xl font-semibold tabular-nums', 'text-late' => $balance > 0, 'text-paid-dark' => $balance === 0])>{{ \App\Support\Format::amount($balance) }} F</p>

        @if (! $paying && $dues->contains(fn ($d) => $d->remaining() > 0) && auth()->user()->can('recordPayment', $lease))
            <div class="mt-4 flex gap-2">
                <x-ui.button type="button" wire:click="startPayment" icon="cash" class="flex-1 !min-h-12 !rounded-xl !px-5 !text-base sm:flex-none">Encaisser</x-ui.button>
                <x-ui.call-button :phone="$lease->tenant->phone" class="!min-h-12 !px-4 !text-base" />
            </div>
        @endif

        @if ($paying)
            <form wire:submit="recordPayment" x-init="$nextTick(() => $el.scrollIntoView({ block: 'nearest', behavior: 'smooth' }))" class="scroll-mt-4 scroll-mb-28 mt-4 grid gap-4 rounded-xl bg-lime-100/50 p-4 ring-1 ring-forest-600 sm:grid-cols-2">
                <h2 class="text-lg font-semibold sm:col-span-2">Combien avez-vous reçu ?</h2>
                <x-ui.input label="Montant reçu (FCFA)" name="amount" type="number" min="1" inputmode="numeric" class="bg-white !text-xl font-semibold"
                    hint="S'il a payé une partie seulement, tapez ce qu'il a donné. Le reste sera gardé en dette." />
                <fieldset>
                    <legend class="text-sm font-medium text-gray-700">Payé comment ?</legend>
                    <div class="mt-1 grid grid-cols-2 gap-2">
                        @foreach (['cash' => ['cash', 'Espèces'], 'momo_direct' => ['phone', 'Mobile Money']] as $value => [$icon, $text])
                            <label class="flex min-h-14 cursor-pointer flex-col items-center justify-center gap-1 rounded-xl bg-white p-2 text-center text-sm font-semibold ring-1 ring-gray-300 has-checked:bg-forest-800 has-checked:text-white has-checked:ring-2 has-checked:ring-forest-800 has-focus-visible:ring-4 has-focus-visible:ring-lime-300">
                                <input type="radio" name="method" value="{{ $value }}" wire:model.live="method" class="sr-only">
                                <x-ui.icon :name="$icon" /> {{ $text }}
                            </label>
                        @endforeach
                    </div>
                    @error('method') <p class="mt-1 text-sm text-late">{{ $message }}</p> @enderror
                </fieldset>
                <x-ui.input label="Date du paiement" name="paidAt" type="date" class="bg-white" />
                @if ($method === 'momo_direct')
                    <x-ui.input label="Référence MoMo (facultatif)" name="reference" class="bg-white" hint="Évite d'enregistrer deux fois le même transfert." />
                @endif
                <div class="flex gap-2 sm:col-span-2">
                    <x-ui.button icon="check" class="flex-1 !min-h-12 !rounded-xl !px-5 !text-base sm:flex-none">Valider</x-ui.button>
                    <x-ui.button type="button" variant="secondary" wire:click="$set('paying', false)" class="!min-h-12 !rounded-xl">Annuler</x-ui.button>
                </div>
            </form>
        @endif
    </div>

    @php($pending = $payments->where('status', App\Enums\PaymentStatus::Pending))
    @if ($pending->isNotEmpty())
        <h2 class="mb-3 text-lg font-semibold">Paiements à confirmer</h2>
        @error('payments') <p class="mb-2 text-sm text-late">{{ $message }}</p> @enderror
        <div class="mb-8 space-y-2">
            @foreach ($pending as $payment)
                <div wire:key="pending-{{ $payment->id }}" class="flex flex-wrap items-center justify-between gap-3 rounded-xl bg-amber-50 p-4 ring-1 ring-amber-200">
                    <p class="text-sm">{{ \App\Support\Format::amount($payment->amount) }} F par {{ $payment->method->label() }} pour {{ \App\Support\Format::month($payment->due->period) }}@if ($payment->provider_ref) · réf. {{ $payment->provider_ref }}@endif</p>
                    @can('confirmPayment', $lease)
                        <div class="flex w-full flex-wrap gap-2 sm:w-auto">
                            <x-ui.button type="button" wire:click="confirmPayment({{ $payment->id }})" icon="check" class="!px-5 !py-3 !text-base">J'ai reçu l'argent</x-ui.button>
                            <x-ui.button type="button" variant="secondary" wire:click="rejectPayment({{ $payment->id }})" wire:confirm="Rejeter ce paiement ?" icon="x">Pas reçu</x-ui.button>
                        </div>
                    @endcan
                </div>
            @endforeach
        </div>
    @endif

    <h2 class="mb-3 text-lg font-semibold">Loyers mois par mois</h2>
    <x-ui.dues-table :dues="$dues" />

    @if ($lease->status === App\Enums\LeaseStatus::Active)
        @php($waText = "Bonjour {$lease->tenant->name}, voici votre lien pour payer le loyer et avoir votre reçu : {$payLink}")
        <div class="mt-8 rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-200">
            <p class="mb-2 text-sm font-semibold">Lien de paiement du locataire</p>
            <x-ui.share-link :link="$payLink" :phone="$lease->tenant->phone" :text="$waText" />
        </div>
    @endif

    {{-- Consulté de temps en temps : replié pour garder la page courte. --}}
    <h2 class="mt-8 mb-3 text-lg font-semibold">En savoir plus</h2>
    <details class="group mt-3 rounded-xl bg-white shadow-sm ring-1 ring-gray-200" wire:ignore.self>
        <summary class="flex min-h-14 cursor-pointer list-none items-center justify-between gap-3 px-4 text-base font-semibold [&::-webkit-details-marker]:hidden">Conditions du bail <x-ui.icon name="chevron-down" class="text-gray-400 transition group-open:rotate-180" /></summary>
        <div class="border-t border-gray-100 p-3">
            <dl class="grid grid-cols-2 gap-4 p-1 text-sm sm:grid-cols-5">
                <div><dt class="text-gray-500">Loyer</dt><dd class="font-semibold">{{ \App\Support\Format::amount($lease->rent_amount) }} F</dd></div>
                <div><dt class="text-gray-500">À payer avant</dt><dd class="font-semibold">le {{ $lease->due_day }} du mois</dd></div>
                <div><dt class="text-gray-500">Caution</dt><dd class="font-semibold">{{ \App\Support\Format::amount($lease->deposit_amount) }} F</dd></div>
                <div><dt class="text-gray-500">Mois d'avance</dt><dd class="font-semibold">{{ $lease->advance_months }}</dd></div>
                <div><dt class="text-gray-500">Période</dt><dd class="font-semibold">{{ $lease->end_date ? 'du' : 'depuis le' }} {{ $lease->start_date->format('d/m/Y') }}@if ($lease->end_date) au {{ $lease->end_date->format('d/m/Y') }}@endif</dd></div>
            </dl>
        </div>
    </details>
    <details class="group mt-3 rounded-xl bg-white shadow-sm ring-1 ring-gray-200" wire:ignore.self>
        <summary class="flex min-h-14 cursor-pointer list-none items-center justify-between gap-3 px-4 text-base font-semibold [&::-webkit-details-marker]:hidden">Tous les paiements ({{ $payments->count() }}) <x-ui.icon name="chevron-down" class="text-gray-400 transition group-open:rotate-180" /></summary>
        <div class="border-t border-gray-100 p-3">
    <div class="overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-gray-200">
        <table class="table-stack w-full text-left text-sm">
            <thead class="bg-cream text-gray-500">
                <tr>
                    <th class="px-4 py-3 font-medium">Date</th>
                    <th class="px-4 py-3 font-medium">Mois</th>
                    <th class="px-4 py-3 font-medium">Mode</th>
                    <th class="px-4 py-3 text-right font-medium">Montant</th>
                    <th class="px-4 py-3 font-medium">Statut</th>
                    <th class="px-4 py-3 font-medium">Reçu</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($payments as $payment)
                    <tr wire:key="payment-{{ $payment->id }}">
                        <td data-label="Date" class="px-4 py-3 text-gray-600">{{ $payment->paid_at?->format('d/m/Y') ?? '—' }}</td>
                        <td data-label="Mois" class="px-4 py-3">{{ \App\Support\Format::month($payment->due->period) }}</td>
                        <td data-label="Mode" class="px-4 py-3 text-gray-600">{{ $payment->method->label() }}</td>
                        <td data-label="Montant" class="px-4 py-3 text-right font-medium tabular-nums">{{ \App\Support\Format::amount($payment->amount) }} F</td>
                        <td data-label="Statut" class="px-4 py-3">{{ $payment->status->label() }}</td>
                        <td class="cell-actions px-4 py-3">
                            @if ($payment->receipt)
                                <x-ui.receipt-button :href="route('receipts.show', $payment->receipt)" :number="$payment->receipt->number" class="w-full sm:w-auto" />
                            @else
                                <span class="hidden text-gray-400 sm:inline">—</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-gray-500">Aucun paiement.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
        </div>
    </details>
    <details class="group mt-3 rounded-xl bg-white shadow-sm ring-1 ring-gray-200" wire:ignore.self>
        <summary class="flex min-h-14 cursor-pointer list-none items-center justify-between gap-3 px-4 text-base font-semibold [&::-webkit-details-marker]:hidden">Messages WhatsApp ({{ $messages->count() }}) <x-ui.icon name="chevron-down" class="text-gray-400 transition group-open:rotate-180" /></summary>
        <div class="border-t border-gray-100 p-3">
    @unless ($lease->tenant->whatsapp_opt_in)
        <p class="mb-3 rounded-xl bg-amber-50 p-3 text-sm text-amber-800 ring-1 ring-amber-200">Le locataire n'a pas accepté WhatsApp : il ne reçoit ni rappels ni reçus. @can('update', $lease->tenant)<a href="{{ route('tenants.index', ['modifier' => $lease->tenant_id]) }}" wire:navigate class="font-semibold underline">Modifier sa fiche</a>@endcan</p>
    @endunless
    <div class="overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-gray-200">
        <ul class="divide-y divide-gray-100 text-sm">
            @forelse ($messages as $message)
                <li class="flex flex-wrap items-center justify-between gap-x-3 px-4 py-3" wire:key="msg-{{ $message->id }}">
                    <span>{{ $message->kind->label() }} <span class="text-gray-400">· {{ $message->created_at->format('d/m H:i') }}</span></span>
                    <span @class(['font-medium', 'text-late' => $message->status->value === 'failed', 'text-forest-700' => in_array($message->status->value, ['delivered', 'read']), 'text-gray-600' => ! in_array($message->status->value, ['failed', 'delivered', 'read'])])>{{ $message->status->label() }}</span>
                </li>
            @empty
                <li class="px-4 py-6 text-center text-gray-500">Aucun message envoyé.</li>
            @endforelse
        </ul>
    </div>
        </div>
    </details>
</div>
