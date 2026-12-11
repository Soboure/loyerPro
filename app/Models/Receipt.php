<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOwner;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['owner_id', 'payment_id', 'number', 'pdf_path', 'sent_at'])]
class Receipt extends Model
{
    use BelongsToOwner, HasFactory;

    protected function casts(): array
    {
        return ['sent_at' => 'datetime'];
    }

    protected function resolveOwnerIdFromParent(): ?int
    {
        return $this->payment?->owner_id;
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }
}
