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
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts::guest')]
#[Title('Créer un compte')]
class Register extends Component
{
    use ChoosesPhoneCountry;

    public string $step = 'details'; // details -> code

    public string $name = '';

    public string $phone = '';

    public string $password = '';

    public string $password_confirmation = '';

    public string $code = '';

    #[Locked]
    public string $normalizedPhone = '';

    public function sendCode(OtpService $otp): void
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

        if (! PhoneNumber::canReceiveSms($phone)) {
            $this->addError('phone', 'Ce pays n\'est pas encore disponible.');

            return;
        }

        if (User::where('phone', $phone)->exists()) {
            $this->addError('phone', 'Un compte existe déjà avec ce numéro. Connectez-vous.');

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

        $this->normalizedPhone = $phone;
        $this->step = 'code';
    }

    public function verify(OtpService $otp): void
    {
        $this->validate(['code' => ['required', 'digits:6']]);

        if (! $otp->verify($this->normalizedPhone, 'register', $this->code)) {
            $this->addError('code', 'Code incorrect ou expiré.');

            return;
        }

        $user = User::create([
            'name' => $this->name,
            'phone' => $this->normalizedPhone,
            'password' => Hash::make($this->password),
            'role' => UserRole::Owner,
            'phone_verified_at' => now(),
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
