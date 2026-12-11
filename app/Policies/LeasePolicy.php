<?php

namespace App\Policies;

use App\Models\Lease;
use App\Models\ManagerAccess;
use App\Models\User;
use App\Policies\Concerns\ChecksOwnership;

/**
 * Le gestionnaire délégué consulte ; seul le propriétaire (ou l'admin) modifie.
 */
class LeasePolicy
{
    use ChecksOwnership;

    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Lease $model): bool
    {
        return $this->canSee($user, $model);
    }

    public function create(User $user): bool
    {
        return $user->isOwner();
    }

    public function update(User $user, Lease $model): bool
    {
        return $this->owns($user, $model);
    }

    /**
     * Encaisser : le propriétaire, ou un gestionnaire ayant la permission « payments.cash ».
     */
    public function recordPayment(User $user, Lease $model): bool
    {
        return $this->owns($user, $model) || $this->managerAllows($user, $model, 'payments.cash');
    }

    /**
     * Confirmer / rejeter un paiement MoMo déclaré : propriétaire, ou gestionnaire « payments.confirm ».
     */
    public function confirmPayment(User $user, Lease $model): bool
    {
        return $this->owns($user, $model) || $this->managerAllows($user, $model, 'payments.confirm');
    }

    private function managerAllows(User $user, Lease $model, string $permission): bool
    {
        return $user->isManager() && ManagerAccess::withoutGlobalScopes()
            ->where('owner_id', $model->owner_id)
            ->where('manager_id', $user->id)
            ->get()
            ->contains(fn ($access) => $access->allows($permission));
    }

    public function delete(User $user, Lease $model): bool
    {
        return $this->owns($user, $model);
    }
}
