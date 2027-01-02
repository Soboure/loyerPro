<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

/** Compte : propriétaire, gestionnaire ou super-admin (voir UserRole). Identifiant = numéro de téléphone. */
#[Fillable(['name', 'phone', 'email', 'password', 'role', 'locale', 'phone_verified_at'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'phone_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
        ];
    }

    public function isOwner(): bool
    {
        return $this->role === UserRole::Owner;
    }

    public function isManager(): bool
    {
        return $this->role === UserRole::Manager;
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    /** Peut encaisser des loyers : le propriétaire, ou un gestionnaire ayant reçu ce droit d'au moins un propriétaire. */
    public function canCollect(): bool
    {
        return $this->isOwner()
            || ($this->isManager() && ManagerAccess::withoutGlobalScopes()->where('manager_id', $this->id)->get()
                ->contains(fn (ManagerAccess $access) => $access->allows('payments.cash')));
    }

    public function properties(): HasMany
    {
        return $this->hasMany(Property::class, 'owner_id');
    }

    public function tenants(): HasMany
    {
        return $this->hasMany(Tenant::class, 'owner_id');
    }
}
