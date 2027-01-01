<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOwner;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Accès donné par un propriétaire à un gestionnaire, avec ses permissions. */
#[Fillable(['owner_id', 'manager_id', 'permissions'])]
class ManagerAccess extends Model
{
    use BelongsToOwner, HasFactory;

    protected $table = 'manager_access';

    protected function casts(): array
    {
        return ['permissions' => 'array'];
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    public function allows(string $permission): bool
    {
        return in_array($permission, $this->permissions ?? [], true);
    }
}
