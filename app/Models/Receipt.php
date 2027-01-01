<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOwner;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Reçu numéroté d'un paiement confirmé (le PDF s'intitule « Quittance de loyer »). */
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

    /**
     * Prochain numéro de quittance de l'année : Q-2027-000123.
     * À appeler dans une transaction ; le verrou évite deux numéros identiques.
     */
    public static function nextNumber(?int $year = null): string
    {
        $year ??= (int) now()->format('Y');
        $prefix = "Q-{$year}-";

        $last = static::withoutGlobalScopes()
            ->where('number', 'like', $prefix.'%')
            ->lockForUpdate()
            ->max('number');

        $next = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return $prefix.str_pad((string) $next, 6, '0', STR_PAD_LEFT);
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }
}
