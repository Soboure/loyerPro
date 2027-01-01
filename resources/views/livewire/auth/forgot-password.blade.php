<div>
    <h1 class="mb-1 text-xl font-semibold">Mot de passe oublié</h1>

    @if (! config('auth.otp'))
        <p class="text-gray-700">Contactez l'équipe LoyerPro : nous vous enverrons un lien pour choisir un nouveau mot de passe.</p>
        <p class="mt-3 text-sm text-gray-500">Gestionnaire ? Si vous n'avez pas encore choisi de mot de passe, demandez votre lien au propriétaire.</p>
    @elseif ($step === 'phone')
        <p class="mb-5 text-sm text-gray-500">Nous vous envoyons un code par SMS pour choisir un nouveau mot de passe.</p>
        <form wire:submit="sendCode" class="space-y-4">
            <x-ui.select label="Pays" name="country" :options="\App\Support\PhoneNumber::countryOptions()" :placeholder="null" autocomplete="off" />
            <x-ui.input label="Numéro de téléphone" name="phone" type="tel" autocomplete="tel" />
            <x-ui.button class="w-full">Recevoir le code</x-ui.button>
        </form>
    @else
        <p class="mb-5 text-sm text-gray-500">Si un compte existe pour le <strong>{{ $normalizedPhone }}</strong>, un code vient d'être envoyé.</p>
        <x-ui.test-sms />
        <form wire:submit="resetPassword" class="space-y-4">
            <x-ui.input label="Code reçu" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" />
            <x-ui.input label="Nouveau mot de passe" name="password" type="password" autocomplete="new-password" />
            <x-ui.input label="Confirmer le mot de passe" name="password_confirmation" type="password" autocomplete="new-password" />
            <x-ui.button class="w-full">Changer le mot de passe</x-ui.button>
        </form>
    @endif

    <p class="mt-6 text-center text-sm">
        <a href="{{ route('login') }}" wire:navigate class="text-forest-700 hover:underline">Retour à la connexion</a>
    </p>
</div>
