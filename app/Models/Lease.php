<?php

namespace App\Models;

use App\Enums\LeaseStatus;
use App\Models\Concerns\BelongsToOwner;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Bail : un locataire dans un logement, avec son loyer et son jour d'échéance. */
#[Fillable(['owner_id', 'unit_id', 'tenant_id', 'rent_amount', 'due_day', 'deposit_amount', 'advance_months', 'start_date', 'end_date', 'status'])]
class Lease extends Model
{
    use BelongsToOwner, HasFactory;

    protected $attributes = ['status' => 'active'];

    protected function casts(): array
    {
        return [
            'status' => LeaseStatus::class,
            'rent_amount' => 'integer',
            'due_day' => 'integer',
            'deposit_amount' => 'integer',
            'advance_months' => 'integer',
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    protected function resolveOwnerIdFromParent(): ?int
    {
        return $this->unit?->owner_id;
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function dues(): HasMany
    {
        return $this->hasMany(Due::class);
    }
}
