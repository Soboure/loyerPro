<div>
    <h1 class="mb-1 text-xl font-semibold">Créer un compte propriétaire</h1>

    @if ($step === 'details')
        <p class="mb-5 text-sm text-gray-500">
            {{ config('auth.otp') ? 'Un code de vérification vous sera envoyé par SMS.' : 'Vous vous connecterez ensuite avec votre numéro et votre mot de passe.' }}
        </p>
        <form wire:submit="submit" class="space-y-4">
            <x-ui.input label="Nom complet" name="name" autocomplete="name" />
            <x-ui.select label="Pays" name="country" :options="\App\Support\PhoneNumber::countryOptions()" :placeholder="null" autocomplete="off" />
            <x-ui.input label="Numéro de téléphone" name="phone" type="tel" autocomplete="tel"
                hint="Tapez votre numéro comme d'habitude." />
            <x-ui.input label="Mot de passe" name="password" type="password" autocomplete="new-password" hint="8 caractères minimum." />
            <x-ui.input label="Confirmer le mot de passe" name="password_confirmation" type="password" autocomplete="new-password" />
            <x-ui.button class="w-full">{{ config('auth.otp') ? 'Recevoir le code' : 'Créer mon compte' }}</x-ui.button>
        </form>
    @else
        <p class="mb-5 text-sm text-gray-500">Saisissez le code à 6 chiffres envoyé au <strong>{{ $normalizedPhone }}</strong>.</p>
        <x-ui.test-sms />
        @if (session('status'))
            <p class="mb-3 text-sm text-forest-700">{{ session('status') }}</p>
        @endif
        <form wire:submit="verify" class="space-y-4">
            <x-ui.input label="Code reçu" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" />
            <x-ui.button class="w-full">Valider</x-ui.button>
        </form>
        <div class="mt-4 flex justify-between text-sm">
            <button type="button" wire:click="$set('step', 'details')" class="text-gray-600 hover:underline">Modifier le numéro</button>
            <button type="button" wire:click="resend" class="text-forest-700 hover:underline">Renvoyer le code</button>
        </div>
    @endif

    <p class="mt-6 text-center text-sm text-gray-600">
        Déjà inscrit ? <a href="{{ route('login') }}" wire:navigate class="font-medium text-forest-700 hover:underline">Se connecter</a>
    </p>
</div>
