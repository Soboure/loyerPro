<div class="mx-auto max-w-2xl space-y-6">
    <h1 class="text-2xl font-semibold">Encaissement</h1>

    @if ($notice)
        <div class="flex items-center gap-2 rounded-xl bg-emerald-50 px-4 py-3 font-medium text-emerald-800 ring-1 ring-emerald-200">
            <x-ui.icon name="check" class="h-6 w-6" /> {{ $notice }}
        </div>
    @endif

    <section class="space-y-4 rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-200">
        <h2 class="text-lg font-semibold">📲 Mon numéro MoMo</h2>
        <p class="text-sm text-gray-600">Les locataires envoient l'argent sur ce numéro. Vous confirmez ensuite d'un clic. Gratuit.</p>
        <form wire:submit="saveMomo" class="flex flex-wrap items-end gap-3">
            <div class="grow"><x-ui.input label="Numéro MoMo" name="momoNumber" type="tel" /></div>
            <x-ui.button icon="check">Enregistrer</x-ui.button>
        </form>
    </section>

    <section class="space-y-4 rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-200">
        <h2 class="text-lg font-semibold">💳 Paiement en ligne (FedaPay ou KKiaPay)</h2>
        <p class="text-sm text-gray-600">L'argent arrive directement sur <strong>votre</strong> compte marchand. Le paiement est confirmé tout seul et la quittance part automatiquement.</p>

        @if ($locked)
            <x-ui.plan-lock plan="Pro" />
        @endif

        @if ($online)
            <div class="rounded-lg bg-emerald-50 p-3 text-sm text-emerald-800">
                Connecté : <strong>{{ $online->provider->label() }}</strong> {{ $online->sandbox ? '(mode test)' : '' }}
                <p class="mt-2 text-xs text-gray-600">Adresse du webhook à copier dans votre tableau de bord {{ $online->provider->label() }} :</p>
                <code class="mt-1 block break-all rounded bg-white p-2 text-xs">{{ $webhookUrl }}</code>
            </div>
        @endif

        <form wire:submit="saveOnline" class="grid gap-4 sm:grid-cols-2">
            <x-ui.select label="Fournisseur" name="provider" :options="['fedapay' => 'FedaPay', 'kkiapay' => 'KKiaPay']" />
            <x-ui.input label="Clé publique" name="publicKey" />
            <x-ui.input label="Clé secrète" name="secretKey" type="password" hint="Stockée chiffrée. Jamais affichée." />
            <x-ui.input label="Secret du webhook" name="webhookSecret" type="password" />
            <label class="flex items-center gap-2 text-sm sm:col-span-2"><input type="checkbox" wire:model="sandbox" class="rounded border-gray-300"> Mode test (sandbox)</label>
            <div class="flex gap-2 sm:col-span-2">
                <x-ui.button icon="check">{{ $online ? 'Mettre à jour' : 'Connecter' }}</x-ui.button>
                @if ($online)
                    <x-ui.button type="button" variant="secondary" wire:click="disconnect" wire:confirm="Déconnecter ce compte ?">Déconnecter</x-ui.button>
                @endif
            </div>
        </form>
    </section>
</div>
