<?php

namespace App\Livewire\Auth;

use App\Livewire\Concerns\ChoosesPhoneCountry;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Connexion par numéro et mot de passe, bloquée une minute après 5 erreurs. */
#[Layout('layouts::guest')]
#[Title('Connexion')]
class Login extends Component
{
    use ChoosesPhoneCountry;

    public string $phone = '';

    public string $password = '';

    public bool $remember = false;

    public function login(): void
    {
        $this->validate([
            'phone' => ['required', 'string', 'max:25'],
            'password' => ['required', 'string'],
        ]);

        $phone = $this->normalizedInput() ?? $this->phone;
        $key = 'login:'.$phone.'|'.request()->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->addError('phone', 'Trop de tentatives. Réessayez dans '.RateLimiter::availableIn($key).' secondes.');

            return;
        }

        if (! Auth::attempt(['phone' => $phone, 'password' => $this->password], $this->remember)) {
            RateLimiter::hit($key, 60);
            $this->addError('phone', 'Numéro ou mot de passe incorrect.');

            return;
        }

        RateLimiter::clear($key);
        session()->regenerate();

        $this->redirectIntended(route('dashboard'), navigate: true);
    }

    public function render()
    {
        return view('livewire.auth.login');
    }
}
