<div class="mx-auto max-w-2xl">
    <x-ui.back :href="$tenantId ? route('tenants.show', $tenantId) : route('tenants.index')">{{ $tenantId ? 'Retour au locataire' : 'Locataires' }}</x-ui.back>
    <h1 class="mb-6 text-2xl font-semibold">Nouveau bail</h1>

    @if ($units->isEmpty())
        <div class="rounded-xl border-2 border-dashed border-gray-300 p-8 text-center text-gray-600">
            Aucun logement libre. <a href="{{ route('properties.index') }}" wire:navigate class="text-forest-700 hover:underline">Ajoutez un logement</a> d'abord.
        </div>
    @else
        <form wire:submit="save" class="space-y-6">
            <section class="space-y-4 rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-200">
                <h2 class="font-semibold">Logement</h2>
                <x-ui.select label="Logement libre" name="unitId" :options="$units" live />
            </section>

            <section class="space-y-4 rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-200">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="font-semibold">Locataire</h2>
                    @if ($tenants->isNotEmpty())
                        <div class="flex gap-1 rounded-lg bg-gray-100 p-1 text-sm">
                            <button type="button" wire:click="$set('tenantMode', 'new')" @class(['min-h-10 rounded-md px-4 py-1', 'bg-white shadow-sm font-medium' => $tenantMode === 'new'])>Nouveau</button>
                            <button type="button" wire:click="$set('tenantMode', 'existing')" @class(['min-h-10 rounded-md px-4 py-1', 'bg-white shadow-sm font-medium' => $tenantMode === 'existing'])>Existant</button>
                        </div>
                    @endif
                </div>
                @if ($tenantMode === 'existing')
                    <x-ui.select label="Locataire" name="tenantId" :options="$tenants" />
                @else
                    <div class="grid gap-4 sm:grid-cols-2">
                        <x-ui.input label="Nom complet" name="tenantName" />
                        <x-ui.input label="Numéro WhatsApp" name="tenantPhone" type="tel" hint="Ex. 01 97 00 00 00. Autre pays : commencez par +." />
                    </div>
                    <label class="flex items-start gap-2 text-sm text-gray-700">
                        <input type="checkbox" wire:model="whatsappOptIn" class="mt-0.5 h-5 w-5 shrink-0 rounded border-gray-300">
                        <span>Le locataire accepte de recevoir ses rappels et ses reçus sur WhatsApp.</span>
                    </label>
                @endif
            </section>

            <section class="grid gap-4 rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-200 sm:grid-cols-2">
                <h2 class="font-semibold sm:col-span-2">Loyer et dates</h2>
                <x-ui.input label="Loyer mensuel (FCFA)" name="rentAmount" type="number" min="0" inputmode="numeric" />
                <x-ui.input label="Jour de paiement (1 à 28)" name="dueDay" type="number" min="1" inputmode="numeric" max="28" hint="Le loyer est dû ce jour-là chaque mois." />
                <x-ui.input label="Caution (FCFA)" name="depositAmount" type="number" min="0" inputmode="numeric" />
                <x-ui.input label="Mois d'avance déjà versés" name="advanceMonths" type="number" min="0" inputmode="numeric" max="24" hint="Ces mois seront marqués payés, avec un reçu." />
                <x-ui.input label="Date d'entrée" name="startDate" type="date" />
            </section>

            <div class="flex gap-2">
                <x-ui.button icon="home-key" class="flex-1 !px-5 !py-3 !text-base sm:flex-none">Créer le bail</x-ui.button>
                <a href="{{ $tenantId ? route('tenants.show', $tenantId) : route('tenants.index') }}" wire:navigate class="inline-flex min-h-11 items-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-cream-dark">Annuler</a>
            </div>
        </form>
    @endif
</div>
