<div>
    <h1 class="mb-1 text-xl font-semibold">Choisir mon mot de passe</h1>
    <p class="mb-5 text-sm text-gray-500">Bonjour {{ $user->name }}. Vous vous connecterez avec le numéro <strong>{{ $user->phone }}</strong> et ce mot de passe.</p>

    <form wire:submit="save" class="space-y-4">
        <x-ui.input label="Mot de passe" name="password" type="password" autocomplete="new-password" hint="8 caractères minimum." />
        <x-ui.input label="Confirmer le mot de passe" name="password_confirmation" type="password" autocomplete="new-password" />
        <x-ui.button class="w-full">Enregistrer</x-ui.button>
    </form>
</div>
