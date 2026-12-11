<?php

namespace App\Policies;

use App\Models\Property;
use App\Models\User;
use App\Policies\Concerns\ChecksOwnership;

/**
 * Le gestionnaire délégué consulte ; seul le propriétaire (ou l'admin) modifie.
 */
class PropertyPolicy
{
    use ChecksOwnership;

    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Property $model): bool
    {
        return $this->canSee($user, $model);
    }

    public function create(User $user): bool
    {
        return $user->isOwner();
    }

    public function update(User $user, Property $model): bool
    {
        return $this->owns($user, $model);
    }

    public function delete(User $user, Property $model): bool
    {
        return $this->owns($user, $model);
    }
}
