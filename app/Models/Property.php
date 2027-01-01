<?php

namespace App\Models;

use App\Enums\PropertyType;
use App\Models\Concerns\BelongsToOwner;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Bien : une maison ou un immeuble, qui contient des logements. */
#[Fillable(['owner_id', 'name', 'city', 'district', 'address', 'type'])]
class Property extends Model
{
    use BelongsToOwner, HasFactory;

    protected function casts(): array
    {
        return ['type' => PropertyType::class];
    }

    public function units(): HasMany
    {
        return $this->hasMany(Unit::class);
    }
}
