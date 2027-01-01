<div>
    <h1 class="mb-5 text-xl font-semibold">Connexion</h1>

    <form wire:submit="login" class="space-y-4">
        <x-ui.select label="Pays" name="country" :options="\App\Support\PhoneNumber::countryOptions()" :placeholder="null" autocomplete="off" />
        <x-ui.input label="Numéro de téléphone" name="phone" type="tel" autocomplete="tel" />
        <x-ui.input label="Mot de passe" name="password" type="password" autocomplete="current-password" />
        <div class="flex flex-wrap items-center justify-between gap-2 text-sm">
            <label class="flex items-center gap-2 text-gray-600">
                <input type="checkbox" wire:model="remember" class="rounded border-gray-300"> Rester connecté
            </label>
            <a href="{{ route('password.forgot') }}" wire:navigate class="text-forest-700 hover:underline">Mot de passe oublié ?</a>
        </div>
        <x-ui.button class="w-full">Se connecter</x-ui.button>
    </form>

    <p class="mt-6 text-center text-sm text-gray-600">
        Pas encore de compte ? <a href="{{ route('register') }}" wire:navigate class="font-medium text-forest-700 hover:underline">Créer un compte</a>
    </p>
</div>
