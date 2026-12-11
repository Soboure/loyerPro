<?php

namespace App\Http\Controllers;

use App\Enums\NotificationStatus;
use App\Models\AuditLog;
use App\Models\Notification;
use App\Models\Tenant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Webhook WhatsApp Cloud API :
 * - GET : vérification de l'URL par Meta (hub.verify_token) ;
 * - POST : statuts des messages (envoyé, reçu, lu, échoué) et réponses des locataires (STOP / OUI).
 */
class WhatsAppWebhookController extends Controller
{
    private const STOP_WORDS = ['STOP', 'ARRET', 'ARRÊT', 'STOPPER', 'DESABONNER'];

    private const START_WORDS = ['START', 'OUI', 'REPRENDRE'];

    /** Ordre des statuts : un statut plus ancien n'écrase jamais un plus récent. */
    private const RANK = ['queued' => 0, 'failed' => 1, 'sent' => 2, 'delivered' => 3, 'read' => 4];

    public function verify(Request $request): Response
    {
        $token = config('whatsapp.cloud.verify_token');

        abort_unless($token && $request->query('hub_mode') === 'subscribe'
            && hash_equals($token, (string) $request->query('hub_verify_token')), 403);

        return response((string) $request->query('hub_challenge'));
    }

    public function handle(Request $request): JsonResponse
    {
        abort_unless($this->signatureIsValid($request), 401, 'Signature invalide.');

        foreach ($request->input('entry', []) as $entry) {
            foreach ($entry['changes'] ?? [] as $change) {
                $value = $change['value'] ?? [];
                foreach ($value['statuses'] ?? [] as $status) {
                    $this->updateStatus($status);
                }
                foreach ($value['messages'] ?? [] as $message) {
                    $this->handleIncoming($message);
                }
            }
        }

        return response()->json(['ok' => true]);
    }

    private function signatureIsValid(Request $request): bool
    {
        $secret = config('whatsapp.cloud.app_secret');
        if (! $secret) {
            // Sans secret configuré, on n'accepte les webhooks qu'avec le driver de test.
            return config('whatsapp.driver') === 'log';
        }

        $expected = 'sha256='.hash_hmac('sha256', $request->getContent(), $secret);

        return hash_equals($expected, (string) $request->header('X-Hub-Signature-256'));
    }

    private function updateStatus(array $status): void
    {
        $new = $status['status'] ?? null;
        if (! isset(self::RANK[$new]) || empty($status['id'])) {
            return;
        }

        $notification = Notification::withoutGlobalScopes()->where('provider_message_id', $status['id'])->first();
        if (! $notification || self::RANK[$new] < self::RANK[$notification->status->value]) {
            return;
        }

        $notification->status = NotificationStatus::from($new);
        if ($new === 'failed') {
            $notification->error = mb_substr($status['errors'][0]['title'] ?? $status['errors'][0]['message'] ?? 'Échec WhatsApp', 0, 500);
        }
        $notification->save();
    }

    private function handleIncoming(array $message): void
    {
        $text = mb_strtoupper(trim($message['text']['body'] ?? $message['button']['text'] ?? ''));
        $phone = '+'.ltrim((string) ($message['from'] ?? ''), '+');
        if ($phone === '+' || $text === '') {
            return;
        }

        $optIn = match (true) {
            in_array($text, self::STOP_WORDS, true) => false,
            in_array($text, self::START_WORDS, true) => true,
            default => null,
        };
        if ($optIn === null) {
            return;
        }

        Tenant::withoutGlobalScopes()->where('phone', $phone)->get()->each(function (Tenant $tenant) use ($optIn) {
            $tenant->forceFill([
                'whatsapp_opt_in' => $optIn,
                'whatsapp_opt_in_at' => $optIn ? now() : null,
            ])->save();

            AuditLog::record($optIn ? 'tenant.whatsapp_opt_in' : 'tenant.whatsapp_stop', $tenant);
        });
    }
}
