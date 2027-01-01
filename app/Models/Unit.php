<?php

namespace App\Models;

use App\Enums\LeaseStatus;
use App\Enums\UnitStatus;
use App\Enums\UnitType;
use App\Models\Concerns\BelongsToOwner;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** Logement à louer dans un bien (chambre, appartement…). */
#[Fillable(['owner_id', 'property_id', 'label', 'type', 'default_rent', 'status'])]
class Unit extends Model
{
    use BelongsToOwner, HasFactory;

    protected $attributes = ['status' => 'free'];

    protected function casts(): array
    {
        return [
            'type' => UnitType::class,
            'status' => UnitStatus::class,
            'default_rent' => 'integer',
        ];
    }

    protected function resolveOwnerIdFromParent(): ?int
    {
        return $this->property?->owner_id;
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function leases(): HasMany
    {
        return $this->hasMany(Lease::class);
    }

    public function activeLease(): HasOne
    {
        return $this->hasOne(Lease::class)->where('status', LeaseStatus::Active);
    }
}
