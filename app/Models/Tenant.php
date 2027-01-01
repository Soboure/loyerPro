<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOwner;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Locataire. Il n'a pas de compte ; whatsapp_opt_in = il accepte les messages. */
#[Fillable(['owner_id', 'name', 'phone', 'whatsapp_opt_in', 'whatsapp_opt_in_at', 'notes'])]
class Tenant extends Model
{
    use BelongsToOwner, HasFactory;

    protected function casts(): array
    {
        return [
            'whatsapp_opt_in' => 'boolean',
            'whatsapp_opt_in_at' => 'datetime',
        ];
    }

    public function leases(): HasMany
    {
        return $this->hasMany(Lease::class);
    }
}
