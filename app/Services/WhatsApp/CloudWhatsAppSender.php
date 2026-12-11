<?php

namespace App\Services\WhatsApp;

use App\Contracts\WhatsAppSender;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * WhatsApp Cloud API (graph.facebook.com). Messages hors conversation = modèles « utility ».
 */
class CloudWhatsAppSender implements WhatsAppSender
{
    public function sendTemplate(string $phone, string $template, array $params, ?array $document = null): string
    {
        $config = config('whatsapp.cloud');
        if (! $config['phone_number_id'] || ! $config['token']) {
            throw new RuntimeException('WhatsApp Cloud API non configurée (WHATSAPP_PHONE_NUMBER_ID / WHATSAPP_TOKEN).');
        }

        $components = [];
        if ($document) {
            $components[] = ['type' => 'header', 'parameters' => [['type' => 'document', 'document' => $document]]];
        }
        if ($params) {
            $components[] = ['type' => 'body', 'parameters' => array_map(
                fn ($p) => ['type' => 'text', 'text' => self::clean((string) $p)],
                array_values($params),
            )];
        }

        $response = Http::withToken($config['token'])->timeout(15)
            ->post("https://graph.facebook.com/{$config['api_version']}/{$config['phone_number_id']}/messages", [
                'messaging_product' => 'whatsapp',
                'to' => ltrim($phone, '+'),
                'type' => 'template',
                'template' => [
                    'name' => $template,
                    'language' => ['code' => config('whatsapp.language')],
                    'components' => $components,
                ],
            ]);

        if ($response->failed() || ! $response->json('messages.0.id')) {
            throw new RuntimeException('WhatsApp : '.($response->json('error.message') ?? 'HTTP '.$response->status()));
        }

        return $response->json('messages.0.id');
    }

    /** Meta refuse les retours à la ligne, tabulations et plus de 4 espaces dans une variable. */
    private static function clean(string $value): string
    {
        return mb_substr(trim(preg_replace('/\s+/', ' ', $value)), 0, 1000);
    }
}
