<?php

namespace App\Services\WhatsApp;

use App\Contracts\WhatsAppSender;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Driver de développement : écrit le message dans storage/logs/laravel.log.
 */
class LogWhatsAppSender implements WhatsAppSender
{
    public function sendTemplate(string $phone, string $template, array $params, ?array $document = null): string
    {
        $body = collect(config('whatsapp.templates'))->firstWhere('name', $template)['body'] ?? $template;
        foreach ($params as $i => $value) {
            $body = str_replace('{{'.($i + 1).'}}', $value, $body);
        }

        Log::info("[WhatsApp] → {$phone} ({$template}) : {$body}".($document ? " [PDF : {$document['link']}]" : ''));

        return 'log_'.Str::ulid();
    }
}
