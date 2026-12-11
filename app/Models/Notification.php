<?php

namespace App\Models;

use App\Enums\NotificationChannel;
use App\Enums\NotificationKind;
use App\Enums\NotificationStatus;
use App\Models\Concerns\BelongsToOwner;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Message WhatsApp / SMS envoyé (rappel, quittance, résumé…).
 * À ne pas confondre avec Illuminate\Notifications\Notification.
 */
#[Fillable(['owner_id', 'due_id', 'recipient_phone', 'channel', 'kind', 'payload', 'dedupe_key', 'provider_message_id', 'status', 'error', 'attempts', 'sent_at'])]
class Notification extends Model
{
    use BelongsToOwner, HasFactory;

    protected $attributes = ['channel' => 'whatsapp', 'status' => 'queued', 'attempts' => 0];

    protected function casts(): array
    {
        return [
            'channel' => NotificationChannel::class,
            'kind' => NotificationKind::class,
            'status' => NotificationStatus::class,
            'attempts' => 'integer',
            'payload' => 'array',
            'sent_at' => 'datetime',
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
}
