<?php

namespace App\Livewire\Settings;

use App\Contracts\SmsSender;
use App\Enums\UserRole;
use App\Exceptions\SmsNotSent;
use App\Models\AuditLog;
use App\Models\ManagerAccess;
use App\Models\User;
use App\Services\Billing\Plans;
use App\Support\PasswordLink;
use App\Support\PhoneNumber;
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

    /** Lien à transmettre au gestionnaire quand aucun SMS ne part (AUTH_OTP=false). */
    public ?string $inviteLink = null;

    public ?string $invitePhone = null;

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

        if (config('auth.otp') && ! PhoneNumber::canReceiveSms($phone)) {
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

        // Sans code SMS, n'importe qui a pu créer ce compte avec le numéro d'un autre : on n'ouvre nos données
        // qu'à un gestionnaire au numéro vérifié, ou que ce propriétaire a lui-même déjà invité.
        if ($user && ! config('auth.otp') && ! $user->phone_verified_at && ! $this->alreadyInvited($user)) {
            $this->addError('phone', 'Ce numéro a déjà un compte gestionnaire. Il faut un autre numéro.');

            return;
        }

        $isNew = ! $user;
        $user ??= User::create([
            'name' => $this->name,
            'phone' => $phone,
            'password' => null, // connexion impossible tant qu'il n'a pas choisi son mot de passe
            'role' => UserRole::Manager,
        ]);

        $access = ManagerAccess::updateOrCreate(
            ['owner_id' => $owner->id, 'manager_id' => $user->id],
            ['permissions' => array_values($this->permissions)],
        );
        AuditLog::record('manager.granted', $access, ['manager_id' => $user->id, 'permissions' => $access->permissions]);

        if (! config('auth.otp')) {
            $this->shareLink($user);

            return;
        }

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

    /** Sans SMS : le propriétaire envoie lui-même le lien (mot de passe à choisir, ou connexion). */
    private function shareLink(User $user): void
    {
        $this->inviteLink = $user->password === null ? PasswordLink::for($user) : route('login');
        $this->invitePhone = $user->phone;
        $this->reset(['name', 'phone']);
        $this->notice = "{$user->name} est ajouté. Envoyez-lui le lien ci-dessous.";
    }

    private function alreadyInvited(User $manager): bool
    {
        return AuditLog::where('action', 'manager.granted')
            ->where('owner_id', auth()->id())
            ->where('changes->manager_id', $manager->id)
            ->exists();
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
        $this->reset(['inviteLink', 'invitePhone']);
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
