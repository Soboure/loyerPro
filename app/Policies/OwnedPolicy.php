<?php

namespace App\Policies;

use App\Models\ManagerAccess;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Règle commune aux biens, logements, locataires et baux :
 * le propriétaire (ou le super-admin) modifie, le gestionnaire délégué consulte seulement.
 */
abstract class OwnedPolicy
{
    public function viewAny(User $user): bool
    {
        return true; // la liste est déjà filtrée par OwnerScope
    }

    public function view(User $user, Model $model): bool
    {
        return $this->owns($user, $model) || $this->access($user, $model) !== null;
    }

    public function create(User $user): bool
    {
        return $user->isOwner();
    }

    public function update(User $user, Model $model): bool
    {
        return $this->owns($user, $model);
    }

    public function delete(User $user, Model $model): bool
    {
        return $this->owns($user, $model);
    }

    /** Le propriétaire de la ligne, ou le super-admin. */
    protected function owns(User $user, Model $model): bool
    {
        return $user->isAdmin() || $model->getAttribute('owner_id') === $user->id;
    }

    /** Accès donné à ce gestionnaire par le propriétaire de la ligne, sinon null. */
    protected function access(User $user, Model $model): ?ManagerAccess
    {
        return $user->isManager()
            ? ManagerAccess::withoutGlobalScopes()
                ->where('owner_id', $model->getAttribute('owner_id'))
                ->where('manager_id', $user->id)
                ->first()
            : null;
    }
}
