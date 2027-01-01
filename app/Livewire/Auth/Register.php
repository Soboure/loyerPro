<?php

namespace App\Livewire\Auth;

use App\Enums\UserRole;
use App\Exceptions\SmsNotSent;
use App\Livewire\Concerns\ChoosesPhoneCountry;
use App\Models\User;
use App\Services\OtpService;
use App\Support\PhoneNumber;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Inscription d'un propriétaire.
 * AUTH_OTP=false (phase de test) : le compte est créé dès l'envoi du formulaire.
 * AUTH_OTP=true : un code SMS est demandé avant de créer le compte.
 */
#[Layout('layouts::guest')]
#[Title('Créer un compte')]
class Register extends Component
{
    /** Inscriptions acceptées par heure et par adresse IP, contre les robots (plusieurs abonnés mobiles partagent une IP). */
    public const MAX_PER_IP = 20;

    use ChoosesPhoneCountry;

    public string $step = 'details'; // details -> code (étape « code » seulement avec AUTH_OTP=true)

    public string $name = '';

    public string $phone = '';

    public string $password = '';

    public string $password_confirmation = '';

    public string $code = '';

    #[Locked]
    public string $normalizedPhone = '';

    /** Formulaire envoyé : vérifie les informations, puis crée le compte ou envoie le code. */
    public function submit(OtpService $otp): void
    {
        $this->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:25'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $phone = $this->normalizedInput();

        if (! $phone) {
            $this->addError('phone', PhoneNumber::INVALID_MESSAGE);

            return;
        }

        if (User::where('phone', $phone)->exists()) {
            $this->addError('phone', 'Un compte existe déjà avec ce numéro. Connectez-vous.');

            return;
        }

        $this->normalizedPhone = $phone;

        if (! config('auth.otp')) {
            $key = 'register-ip:'.request()->ip();
            if (RateLimiter::tooManyAttempts($key, self::MAX_PER_IP)) {
                $this->addError('phone', 'Trop d\'inscriptions depuis cette connexion. Réessayez plus tard.');

                return;
            }
            RateLimiter::hit($key, 3600);
            $this->createAccount();

            return;
        }

        if (! PhoneNumber::canReceiveSms($phone)) {
            $this->addError('phone', 'Ce pays n\'est pas encore disponible.');

            return;
        }

        try {
            if (! $otp->send($phone, 'register')) {
                $this->addError('phone', 'Trop de codes demandés. Réessayez dans '.ceil($otp->availableIn($phone, 'register') / 60).' min.');

                return;
            }
        } catch (SmsNotSent $e) {
            report($e);
            $this->addError('phone', SmsNotSent::USER_MESSAGE);

            return;
        }

        $this->step = 'code';
    }

    /** Étape « code » : le compte n'est créé que si le code est bon. */
    public function verify(OtpService $otp): void
    {
        $this->validate(['code' => ['required', 'digits:6']]);

        if (! $otp->verify($this->normalizedPhone, 'register', $this->code)) {
            $this->addError('code', 'Code incorrect ou expiré.');

            return;
        }

        $this->createAccount(phoneVerified: true);
    }

    private function createAccount(bool $phoneVerified = false): void
    {
        $user = User::create([
            'name' => $this->name,
            'phone' => $this->normalizedPhone,
            'password' => Hash::make($this->password),
            'role' => UserRole::Owner,
            'phone_verified_at' => $phoneVerified ? now() : null,
        ]);

        Auth::login($user);
        session()->regenerate();

        $this->redirectRoute('dashboard', navigate: true);
    }

    public function resend(OtpService $otp): void
    {
        try {
            if (! $otp->send($this->normalizedPhone, 'register')) {
                $this->addError('code', 'Trop de codes demandés. Réessayez dans '.ceil($otp->availableIn($this->normalizedPhone, 'register') / 60).' min.');

                return;
            }
        } catch (SmsNotSent $e) {
            report($e);
            $this->addError('code', SmsNotSent::USER_MESSAGE);

            return;
        }

        session()->flash('status', 'Nouveau code envoyé.');
    }

    public function render()
    {
        return view('livewire.auth.register');
    }
}
