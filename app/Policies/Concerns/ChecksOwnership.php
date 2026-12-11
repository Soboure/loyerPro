<?php

namespace App\Policies\Concerns;

use App\Models\ManagerAccess;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

trait ChecksOwnership
{
    /** Le propriétaire de la ligne, ou le super-admin. */
    protected function owns(User $user, Model $model): bool
    {
        return $user->isAdmin() || $model->getAttribute('owner_id') === $user->id;
    }

    /** Propriétaire, admin, ou gestionnaire à qui le propriétaire a donné accès. */
    protected function canSee(User $user, Model $model): bool
    {
        if ($this->owns($user, $model)) {
            return true;
        }

        return $user->isManager() && ManagerAccess::withoutGlobalScopes()
            ->where('owner_id', $model->getAttribute('owner_id'))
            ->where('manager_id', $user->id)
            ->exists();
    }
}
