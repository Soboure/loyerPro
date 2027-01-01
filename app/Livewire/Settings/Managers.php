<?php

namespace App\Livewire\Settings;

use App\Contracts\SmsSender;
use App\Enums\UserRole;
use App\Exceptions\SmsNotSent;
use App\Models\AuditLog;
use App\Models\ManagerAccess;
use App\Models\User;
use App\Services\Billing\Plans;
use App\Support\PhoneNumber;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Le propriétaire donne accès à un gestionnaire (proche, agent) par son numéro.
 * Le gestionnaire voit les biens et locataires ; il encaisse / confirme selon ses droits.
 */
#[Title('Gestionnaires')]
class Managers extends Component
{
    public const PERMISSIONS = [
        'payments.cash' => 'Encaisser des espèces',
        'payments.confirm' => 'Confirmer les paiements MoMo',
    ];

    public string $name = '';

    public string $phone = '';

    /** @var list<string> */
    public array $permissions = ['payments.cash', 'payments.confirm'];

    public ?string $notice = null;

    public function mount(): void
    {
        abort_unless(auth()->user()->isOwner(), 403);
    }

    public function add(SmsSender $sms): void
    {
        if (! Plans::ownerHas(auth()->id(), 'managers')) {
            $this->addError('phone', 'Le gestionnaire délégué est inclus dans le plan Pro.');

            return;
        }
        $this->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string'],
            'permissions' => ['array'],
            'permissions.*' => ['in:'.implode(',', array_keys(self::PERMISSIONS))],
        ]);

        $phone = PhoneNumber::normalize($this->phone, PhoneNumber::localCountry(auth()->user()->phone));
        if (! $phone) {
            $this->addError('phone', PhoneNumber::INVALID_MESSAGE);

            return;
        }

        if (! PhoneNumber::canReceiveSms($phone)) {
            $this->addError('phone', 'Ce pays n\'est pas encore disponible.');

            return;
        }

        $owner = auth()->user();
        $user = User::firstWhere('phone', $phone);

        if ($user && ! $user->isManager()) {
            $this->addError('phone', 'Ce numéro a déjà un compte propriétaire. Il faut un autre numéro pour le gestionnaire.');

            return;
        }

        $alreadyAdded = $user && ManagerAccess::where('manager_id', $user->id)->exists();
        if (! $alreadyAdded && ! Plans::canAddManager($owner->id)) {
            $this->addError('phone', 'Le plan Pro permet 1 gestionnaire. Pour en ajouter un autre, passez au plan Premium dans « Abonnement ».');

            return;
        }

        $isNew = ! $user;
        $user ??= User::create([
            'name' => $this->name,
            'phone' => $phone,
            'password' => Hash::make(Str::random(32)), // il choisit son mot de passe via « Mot de passe oublié » (OTP)
            'role' => UserRole::Manager,
        ]);

        $access = ManagerAccess::updateOrCreate(
            ['owner_id' => $owner->id, 'manager_id' => $user->id],
            ['permissions' => array_values($this->permissions)],
        );
        AuditLog::record('manager.granted', $access, ['manager_id' => $user->id, 'permissions' => $access->permissions]);

        $url = route($isNew ? 'password.forgot' : 'login');
        try {
            $sms->send($phone, "{$owner->name} vous a ajouté comme gestionnaire sur LoyerPro. "
                .($isNew ? "Créez votre mot de passe ici : {$url}" : "Connectez-vous : {$url}"));
            $smsStatus = 'Un SMS lui a été envoyé.';
        } catch (SmsNotSent $e) {
            // L'accès est déjà enregistré : le propriétaire transmet le lien lui-même.
            report($e);
            $smsStatus = "Le SMS n'est pas parti : envoyez-lui ce lien : {$url}";
        }

        $this->reset(['name', 'phone']);
        $this->notice = "{$user->name} peut maintenant gérer vos loyers. {$smsStatus}";
    }

    public function togglePermission(int $accessId, string $permission): void
    {
        abort_unless(array_key_exists($permission, self::PERMISSIONS), 422);
        $access = ManagerAccess::findOrFail($accessId);
        $perms = collect($access->permissions);
        $access->update(['permissions' => ($perms->contains($permission) ? $perms->reject(fn ($p) => $p === $permission) : $perms->push($permission))->values()->all()]);
    }

    public function revoke(int $accessId): void
    {
        $access = ManagerAccess::findOrFail($accessId);
        AuditLog::record('manager.revoked', $access, ['manager_id' => $access->manager_id]);
        $access->delete();
        $this->notice = 'Accès retiré.';
    }

    public function render()
    {
        return view('livewire.settings.managers', [
            'accesses' => ManagerAccess::with('manager')->latest('id')->get(),
            'labels' => self::PERMISSIONS,
            'locked' => ! Plans::ownerHas(auth()->id(), 'managers'),
        ]);
    }
}
