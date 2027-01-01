<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Enums\PaymentProvider;
use App\Enums\PaymentStatus;
use App\Models\Concerns\BelongsToOwner;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** Paiement d'une échéance. Toujours créé par PaymentRecorder ou LeaseManager. */
#[Fillable(['owner_id', 'due_id', 'amount', 'method', 'provider', 'provider_ref', 'status', 'paid_at', 'confirmed_by', 'confirmed_at'])]
class Payment extends Model
{
    use BelongsToOwner, HasFactory;

    protected $attributes = ['status' => 'pending'];

    protected function casts(): array
    {
        return [
            'method' => PaymentMethod::class,
            'provider' => PaymentProvider::class,
            'status' => PaymentStatus::class,
            'amount' => 'integer',
            'paid_at' => 'datetime',
            'confirmed_at' => 'datetime',
        ];
    }

    protected function resolveOwnerIdFromParent(): ?int
    {
        return $this->due?->owner_id;
    }

    public function due(): BelongsTo
    {
        return $this->belongsTo(Due::class);
    }

    public function confirmedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    public function receipt(): HasOne
    {
        return $this->hasOne(Receipt::class);
    }
}
