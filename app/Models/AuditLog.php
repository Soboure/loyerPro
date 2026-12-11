<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Journal d'audit en écriture seule (pas de updated_at).
 */
#[Fillable(['user_id', 'owner_id', 'action', 'model_type', 'model_id', 'changes', 'ip_address'])]
class AuditLog extends Model
{
    const UPDATED_AT = null;

    protected function casts(): array
    {
        return ['changes' => 'array', 'created_at' => 'datetime'];
    }

    /**
     * Enregistre une action sensible (paiement confirmé à la main, suppression…).
     */
    public static function record(string $action, ?Model $model = null, ?array $changes = null): self
    {
        return static::create([
            'user_id' => auth()->id(),
            'owner_id' => $model?->getAttribute('owner_id'),
            'action' => $action,
            'model_type' => $model ? $model->getMorphClass() : null,
            'model_id' => $model?->getKey(),
            'changes' => $changes,
            'ip_address' => request()?->ip(),
        ]);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function model(): MorphTo
    {
        return $this->morphTo();
    }
}
