<?php

namespace App\Livewire\Auth;

use App\Exceptions\SmsNotSent;
use App\Livewire\Concerns\ChoosesPhoneCountry;
use App\Models\User;
use App\Services\OtpService;
use App\Support\PhoneNumber;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Mot de passe oublié, par code SMS (AUTH_OTP=true).
 * Sans code SMS, rien ne prouve que le visiteur possède le numéro : la page renvoie vers le support,
 * qui crée un lien avec `php artisan loyerpro:mot-de-passe` (voir App\Support\PasswordLink).
 */
#[Layout('layouts::guest')]
#[Title('Mot de passe oublié')]
class ForgotPassword extends Component
{
    use ChoosesPhoneCountry;

    public string $step = 'phone'; // phone -> reset

    public string $phone = '';

    public string $code = '';

    public string $password = '';

    public string $password_confirmation = '';

    #[Locked]
    public string $normalizedPhone = '';

    public function sendCode(OtpService $otp): void
    {
        abort_unless(config('auth.otp'), 403);
        $this->validate(['phone' => ['required', 'string', 'max:25']]);

        $phone = $this->normalizedInput();

        if (! $phone) {
            $this->addError('phone', PhoneNumber::INVALID_MESSAGE);

            return;
        }

        if (! PhoneNumber::canReceiveSms($phone)) {
            $this->addError('phone', 'Ce pays n\'est pas encore disponible.');

            return;
        }

        // Même réponse que le compte existe ou non, pour ne pas révéler les numéros inscrits.
        try {
            if (User::where('phone', $phone)->exists() && ! $otp->send($phone, 'reset')) {
                $this->addError('phone', 'Trop de codes demandés. Réessayez dans '.ceil($otp->availableIn($phone, 'reset') / 60).' min.');

                return;
            }
        } catch (SmsNotSent $e) {
            report($e);
            $this->addError('phone', SmsNotSent::USER_MESSAGE);

            return;
        }

        $this->normalizedPhone = $phone;
        $this->step = 'reset';
    }

    public function resetPassword(OtpService $otp): void
    {
        abort_unless(config('auth.otp'), 403);
        $this->validate([
            'code' => ['required', 'digits:6'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $user = User::where('phone', $this->normalizedPhone)->first();

        if (! $user || ! $otp->verify($this->normalizedPhone, 'reset', $this->code)) {
            $this->addError('code', 'Code incorrect ou expiré.');

            return;
        }

        $user->forceFill([
            'password' => Hash::make($this->password),
            'phone_verified_at' => $user->phone_verified_at ?? now(),
        ])->save();

        Auth::login($user);
        session()->regenerate();

        $this->redirectRoute('dashboard', navigate: true);
    }

    public function render()
    {
        return view('livewire.auth.forgot-password');
    }
}
