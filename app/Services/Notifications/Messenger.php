<?php

namespace App\Services\Notifications;

use App\Contracts\WhatsAppSender;
use App\Enums\NotificationKind;
use App\Enums\NotificationStatus;
use App\Models\Notification;
use Illuminate\Database\UniqueConstraintViolationException;
use Throwable;

/**
 * Point d'entrée unique des messages WhatsApp : journalise chaque envoi dans
 * `notifications`, évite les doublons (dedupe_key) et permet la relance des échecs.
 */
class Messenger
{
    public function __construct(private WhatsAppSender $sender) {}

    /**
     * @param  list<string|int>  $params
     * @param  array{link:string, filename:string}|null  $document
     * @return Notification|null null si déjà envoyé (doublon)
     */
    public function send(
        NotificationKind $kind,
        string $phone,
        int $ownerId,
        array $params,
        ?string $dedupeKey = null,
        ?int $dueId = null,
        ?array $document = null,
    ): ?Notification {
        if ($dedupeKey && Notification::withoutGlobalScopes()->where('dedupe_key', $dedupeKey)->exists()) {
            return null;
        }

        try {
            $notification = Notification::create([
                'owner_id' => $ownerId,
                'due_id' => $dueId,
                'recipient_phone' => $phone,
                'kind' => $kind,
                'payload' => ['params' => array_map('strval', $params), 'document' => $document],
                'dedupe_key' => $dedupeKey,
            ]);
        } catch (UniqueConstraintViolationException) {
            return null; // envoi concurrent du même message
        }

        return $this->deliver($notification);
    }

    /** Envoie (ou renvoie) une notification enregistrée. */
    public function deliver(Notification $notification): Notification
    {
        $template = config("whatsapp.templates.{$notification->kind->value}.name");
        $payload = $notification->payload ?? [];

        try {
            $id = $this->sender->sendTemplate($notification->recipient_phone, $template, $payload['params'] ?? [], $payload['document'] ?? null);
            $notification->forceFill([
                'provider_message_id' => $id,
                'status' => NotificationStatus::Sent,
                'sent_at' => now(),
                'error' => null,
            ]);
        } catch (Throwable $e) {
            report($e);
            $notification->forceFill(['status' => NotificationStatus::Failed, 'error' => mb_substr($e->getMessage(), 0, 500)]);
        }

        $notification->attempts++;
        $notification->save();

        return $notification;
    }

    /** Relance nocturne : échecs récents qui n'ont pas atteint le nombre maximal de tentatives. */
    public function retryFailed(): int
    {
        $count = 0;
        Notification::withoutGlobalScopes()
            ->where('status', NotificationStatus::Failed)
            ->where('attempts', '<', config('whatsapp.max_attempts'))
            ->where('created_at', '>=', now()->subDays(3))
            ->eachById(function (Notification $n) use (&$count) {
                $this->deliver($n);
                $count++;
            });

        return $count;
    }
}
