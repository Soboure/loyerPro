<?php

namespace App\Livewire\Auth;

use App\Models\User;
use App\Support\PasswordLink;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Page ouverte par un lien PasswordLink : la personne choisit son mot de passe et entre dans l'application. */
#[Layout('layouts::guest')]
#[Title('Choisir mon mot de passe')]
class ChoosePassword extends Component
{
    #[Locked]
    public int $userId;

    #[Locked]
    public string $version;

    public string $password = '';

    public string $password_confirmation = '';

    public function mount(User $user, string $version): void
    {
        $this->userId = $user->id;
        $this->version = $version;
        $this->userFromLink();
    }

    public function save(): void
    {
        $this->validate(['password' => ['required', 'confirmed', Password::min(8)]]);

        $user = $this->userFromLink();
        $user->forceFill(['password' => Hash::make($this->password)])->save();

        Auth::login($user);
        session()->regenerate();

        $this->redirectRoute('dashboard', navigate: true);
    }

    /** Revérifié à l'enregistrement : le lien a pu servir entre-temps dans un autre onglet. */
    private function userFromLink(): User
    {
        $user = User::findOrFail($this->userId);
        abort_unless(hash_equals(PasswordLink::version($user), $this->version), 403, 'Ce lien a déjà servi. Connectez-vous ou demandez un nouveau lien.');

        return $user;
    }

    public function render()
    {
        return view('livewire.auth.choose-password', ['user' => User::findOrFail($this->userId)]);
    }
}
