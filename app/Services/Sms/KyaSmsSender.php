<?php

namespace App\Services\Sms;

use App\Contracts\SmsSender;
use App\Exceptions\SmsNotSent;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * KYA SMS (Bénin), API v3 : POST {base_url}/sms/send, clé dans l'en-tête APIKEY.
 * Contrat repris du SDK officiel (kyasms/kya-sms-php, @kya-sms/sdk).
 *
 * Pas de nouvelle tentative automatique : après un délai dépassé, le SMS a pu partir et être facturé.
 */
class KyaSmsSender implements SmsSender
{
    public function send(string $phone, string $message): void
    {
        $config = config('services.sms.kya');
        if (! $config['api_key'] || ! $config['sender']) {
            throw new SmsNotSent('KYA SMS non configuré (KYA_SMS_API_KEY / KYA_SMS_SENDER).');
        }

        try {
            $response = Http::withHeaders(['APIKEY' => $config['api_key']])
                ->acceptJson()->timeout(15)
                ->post(rtrim($config['base_url'], '/').'/sms/send', [
                    'from' => $config['sender'],
                    'to' => ltrim($phone, '+'),
                    'type' => 'text',
                    'message' => $message,
                    'isBulk' => false,
                    'isTemplate' => false,
                    'source' => 2, // 2 = envoi par l'API
                ]);
        } catch (ConnectionException $e) {
            throw new SmsNotSent('KYA SMS injoignable.', previous: $e);
        }

        if ($response->failed() || $response->json('reason') !== 'success') {
            $detail = match ($response->status()) {
                401 => 'clé API refusée',
                402 => 'solde insuffisant, rechargez le compte',
                default => $response->json('message') ?? $response->json('reason') ?? 'réponse inattendue',
            };

            throw new SmsNotSent("KYA SMS (HTTP {$response->status()}) : ".(is_string($detail) ? $detail : json_encode($detail)));
        }
    }
}
