<?php

namespace App\Models\Scopes;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Auth;

/**
 * Isolation des données : un propriétaire ne voit que ses lignes,
 * un gestionnaire ne voit que celles des propriétaires qui lui ont donné accès,
 * le super-admin voit tout. Hors session (jobs, scheduler, webhooks), aucun filtre :
 * ces traitements filtrent eux-mêmes par owner_id.
 */
class OwnerScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return;
        }

        $column = $model->qualifyColumn('owner_id');

        match ($user->role) {
            UserRole::Admin => null,
            UserRole::Manager => $builder->whereIn($column, function ($query) use ($user) {
                // Requête brute pour éviter une récursion du scope sur ManagerAccess.
                $query->select('owner_id')->from('manager_access')->where('manager_id', $user->id);
            }),
            default => $builder->where($column, $user->id),
        };
    }
}
