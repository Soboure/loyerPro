<?php

namespace App\Models\Concerns;

use App\Enums\UserRole;
use App\Models\Scopes\OwnerScope;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

/**
 * À utiliser sur chaque modèle métier portant une colonne owner_id.
 */
trait BelongsToOwner
{
    public static function bootBelongsToOwner(): void
    {
        static::addGlobalScope(new OwnerScope);

        static::creating(function ($model) {
            if ($model->owner_id) {
                return;
            }

            // D'abord le parent (unité -> bien, bail -> unité, etc.), sinon l'utilisateur connecté.
            $model->owner_id = $model->resolveOwnerIdFromParent();

            $user = Auth::user();
            if (! $model->owner_id && $user instanceof User && $user->role === UserRole::Owner) {
                $model->owner_id = $user->id;
            }
        });
    }

    /**
     * Surchargé par les modèles enfants pour hériter de l'owner_id du parent.
     */
    protected function resolveOwnerIdFromParent(): ?int
    {
        return null;
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }
}
