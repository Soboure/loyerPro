<div>
    @if ($notice)
        <div class="mb-4 rounded-xl bg-lime-100 px-4 py-3 text-forest-800 ring-1 ring-lime-300" role="status">
            <p class="flex items-center gap-2 text-base font-medium"><x-ui.icon name="check" class="h-6 w-6" /> {{ $notice }}</p>
            @if ($newReceipts->isNotEmpty())
                @php($many = $newReceipts->count() > 1)
                @if (! $lease->tenant->whatsapp_opt_in)
                    <p class="mt-1 text-sm">{{ $lease->tenant->name }} n'a pas accepté WhatsApp : {{ $many ? 'les quittances ne lui sont pas envoyées' : 'la quittance ne lui est pas envoyée' }}.</p>
                @elseif (config('whatsapp.driver') === 'log')
                    <p class="mt-1 text-sm">Mode test : aucun message WhatsApp ne part vraiment. En service réel, {{ $lease->tenant->name }} reçoit {{ $many ? 'les quittances' : 'la quittance' }} automatiquement.</p>
                @else
                    <p class="mt-1 text-sm">{{ $lease->tenant->name }} reçoit {{ $many ? 'les quittances' : 'la quittance' }} automatiquement sur WhatsApp. Vous n'avez rien à envoyer.</p>
                @endif
                <div class="mt-3 flex flex-wrap gap-2">
                    @foreach ($newReceipts as $payment)
                        <x-ui.receipt-button :href="route('receipts.show', $payment->receipt)" :number="$payment->receipt->number" class="w-full sm:w-auto">{{ $many ? 'Quittance '.\Illuminate\Support\Carbon::createFromFormat('!Y-m', $payment->due->period)->translatedFormat('F Y') : 'Voir la quittance' }}</x-ui.receipt-button>
                    @endforeach
                </div>
            @endif
        </div>
    @endif
    <a href="{{ route('properties.show', $lease->unit->property) }}" wire:navigate class="text-sm text-gray-500 hover:underline">← {{ $lease->unit->property->name }}</a>

    <div class="mt-2 mb-6 rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-200">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold">{{ $lease->unit->label }} · <a href="{{ route('tenants.show', $lease->tenant) }}" wire:navigate class="hover:underline">{{ $lease->tenant->name }}</a></h1>
                <p class="text-sm text-gray-500">{{ $lease->unit->property->name }} · {{ $lease->tenant->phone }}</p>
            </div>
            <span @class([
                'rounded-full px-3 py-1 text-sm font-medium',
                'bg-lime-100 text-forest-700' => $lease->status === App\Enums\LeaseStatus::Active,
                'bg-gray-100 text-gray-600' => $lease->status === App\Enums\LeaseStatus::Ended,
            ])>Bail {{ strtolower($lease->status->label()) }}</span>
        </div>

        <dl class="mt-5 grid grid-cols-2 gap-4 text-sm sm:grid-cols-5">
            <div><dt class="text-gray-500">Loyer</dt><dd class="font-semibold">{{ number_format($lease->rent_amount, 0, ',', ' ') }} F</dd></div>
            <div><dt class="text-gray-500">Échéance</dt><dd class="font-semibold">le {{ $lease->due_day }} du mois</dd></div>
            <div><dt class="text-gray-500">Caution</dt><dd class="font-semibold">{{ number_format($lease->deposit_amount, 0, ',', ' ') }} F</dd></div>
            <div><dt class="text-gray-500">Mois d'avance</dt><dd class="font-semibold">{{ $lease->advance_months }}</dd></div>
            <div><dt class="text-gray-500">Période</dt><dd class="font-semibold">{{ $lease->start_date->format('d/m/Y') }}@if ($lease->end_date) → {{ $lease->end_date->format('d/m/Y') }}@endif</dd></div>
        </dl>

        <div class="mt-5 flex flex-wrap items-center justify-between gap-3 border-t border-gray-100 pt-4">
            <p class="text-sm">Reste dû à ce jour :
                <strong @class(['text-late' => $balance > 0, 'text-forest-700' => $balance === 0])>{{ number_format($balance, 0, ',', ' ') }} F</strong>
            </p>
            <div class="flex flex-wrap gap-2">
            @if ($balance > 0 || $dues->contains(fn ($d) => $d->remaining() > 0))
                @can('recordPayment', $lease)
                    @unless ($paying)
                        <x-ui.button type="button" wire:click="startPayment" icon="cash" class="!px-5 !py-3 !text-base">Encaisser</x-ui.button>
                    @endunless
                @endcan
            @endif
            @if ($lease->status === App\Enums\LeaseStatus::Active)
                @can('update', $lease)
                    @if ($ending)
                        <form wire:submit="endLease" class="flex flex-wrap items-end gap-2">
                            <x-ui.input label="Date de sortie" name="endDate" type="date" />
                            <x-ui.button variant="danger">Confirmer</x-ui.button>
                            <x-ui.button type="button" variant="secondary" wire:click="$set('ending', false)">Annuler</x-ui.button>
                        </form>
                    @else
                        <x-ui.button type="button" variant="secondary" wire:click="$set('ending', true)" icon="door-out">Terminer le bail</x-ui.button>
                    @endif
                @endcan
            @endif
            </div>
        </div>

        @if ($paying)
            <form wire:submit="recordPayment" class="mt-4 grid gap-4 rounded-xl bg-lime-100/50 p-4 ring-1 ring-forest-600 sm:grid-cols-2">
                <h3 class="font-semibold sm:col-span-2">Encaisser un paiement</h3>
                <x-ui.input label="Montant reçu (FCFA)" name="amount" type="number" min="1" inputmode="numeric"
                    hint="Réparti sur les échéances les plus anciennes. Un montant partiel laisse le reste dû." />
                <x-ui.select label="Mode" name="method" :options="['cash' => 'Espèces', 'momo_direct' => 'MoMo direct (sur mon numéro)']" live />
                <x-ui.input label="Date du paiement" name="paidAt" type="date" />
                @if ($method === 'momo_direct')
                    <x-ui.input label="Référence de la transaction MoMo (facultatif)" name="reference" hint="Évite d'enregistrer deux fois le même transfert." />
                @endif
                <div class="flex gap-2 sm:col-span-2">
                    <x-ui.button icon="check" class="!px-5 !py-3 !text-base">Enregistrer</x-ui.button>
                    <x-ui.button type="button" variant="secondary" wire:click="$set('paying', false)">Annuler</x-ui.button>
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
                    <p class="text-sm">{{ number_format($payment->amount, 0, ',', ' ') }} F par {{ $payment->method->label() }} pour {{ \Illuminate\Support\Carbon::createFromFormat('!Y-m', $payment->due->period)->translatedFormat('F Y') }}@if ($payment->provider_ref) · réf. {{ $payment->provider_ref }}@endif</p>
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

    @if ($lease->status === App\Enums\LeaseStatus::Active)
        @php($waText = "Bonjour {$lease->tenant->name}, voici votre lien pour payer le loyer et recevoir votre quittance : {$payLink}")
        <div class="mb-6 rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-200" x-data="{ copied: false }">
            <p class="mb-2 text-sm font-semibold">🔗 Lien de paiement du locataire</p>
            <div class="flex flex-wrap gap-2">
                <input readonly value="{{ $payLink }}" class="min-h-11 w-full min-w-0 grow rounded-lg sm:w-auto border border-gray-300 bg-cream px-3 py-2 text-xs text-gray-600" x-ref="link">
                <button type="button" x-on:click="navigator.clipboard.writeText($refs.link.value); copied = true; setTimeout(() => copied = false, 2000)"
                    class="min-h-11 flex-1 rounded-lg bg-white px-3 py-2 text-sm font-semibold ring-1 ring-gray-300 sm:flex-none" x-text="copied ? 'Copié ✔' : 'Copier'">Copier</button>
                <a href="https://wa.me/{{ ltrim($lease->tenant->phone, '+') }}?text={{ rawurlencode($waText) }}" target="_blank"
                    class="inline-flex min-h-11 flex-[2] items-center justify-center gap-1 rounded-lg bg-forest-600 px-3 py-2 text-sm font-semibold text-white sm:flex-none"><x-ui.icon name="chat" /> Envoyer sur WhatsApp</a>
            </div>
        </div>
    @endif

    <h2 class="mb-3 text-lg font-semibold">Échéances</h2>
    <x-ui.dues-table :dues="$dues" />

    <h2 class="mt-8 mb-3 text-lg font-semibold">Paiements</h2>
    <div class="overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-gray-200">
        <table class="table-stack w-full text-left text-sm">
            <thead class="bg-cream text-gray-500">
                <tr>
                    <th class="px-4 py-3 font-medium">Date</th>
                    <th class="px-4 py-3 font-medium">Mois</th>
                    <th class="px-4 py-3 font-medium">Mode</th>
                    <th class="px-4 py-3 text-right font-medium">Montant</th>
                    <th class="px-4 py-3 font-medium">Statut</th>
                    <th class="px-4 py-3 font-medium">Quittance</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($payments as $payment)
                    <tr wire:key="payment-{{ $payment->id }}">
                        <td data-label="Date" class="px-4 py-3 text-gray-600">{{ $payment->paid_at?->format('d/m/Y') ?? '—' }}</td>
                        <td data-label="Mois" class="px-4 py-3">{{ \Illuminate\Support\Carbon::createFromFormat('!Y-m', $payment->due->period)->translatedFormat('F Y') }}</td>
                        <td data-label="Mode" class="px-4 py-3 text-gray-600">{{ $payment->method->label() }}</td>
                        <td data-label="Montant" class="px-4 py-3 text-right font-medium tabular-nums">{{ number_format($payment->amount, 0, ',', ' ') }} F</td>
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
    <h2 class="mt-8 mb-3 text-lg font-semibold">💬 Messages WhatsApp</h2>
    @unless ($lease->tenant->whatsapp_opt_in)
        <p class="mb-3 rounded-xl bg-amber-50 p-3 text-sm text-amber-800 ring-1 ring-amber-200">Le locataire n'a pas accepté WhatsApp : il ne reçoit ni rappels ni quittances. Modifiez sa fiche et cochez l'accord WhatsApp.</p>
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
