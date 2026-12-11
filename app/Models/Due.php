<?php

namespace App\Models;

use App\Enums\DueStatus;
use App\Models\Concerns\BelongsToOwner;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['owner_id', 'lease_id', 'period', 'amount', 'amount_paid', 'due_date', 'status'])]
class Due extends Model
{
    use BelongsToOwner, HasFactory;

    protected $attributes = ['status' => 'upcoming', 'amount_paid' => 0];

    protected function casts(): array
    {
        return [
            'status' => DueStatus::class,
            'amount' => 'integer',
            'amount_paid' => 'integer',
            'due_date' => 'date',
        ];
    }

    protected function resolveOwnerIdFromParent(): ?int
    {
        return $this->lease?->owner_id;
    }

    /** Reste à payer, en FCFA. */
    public function remaining(): int
    {
        return max(0, $this->amount - $this->amount_paid);
    }

    public function lease(): BelongsTo
    {
        return $this->belongsTo(Lease::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }
}
