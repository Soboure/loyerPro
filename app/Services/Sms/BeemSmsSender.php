<?php

namespace App\Services\Sms;

use App\Contracts\SmsSender;
use App\Exceptions\SmsNotSent;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Beem Africa, API « Multicountry SMS » : POST {base_url}/send.json, identifiants dans le formulaire.
 * C'est l'offre prévue pour envoyer dans plusieurs pays ; l'API SMS locale de Beem utilise d'autres clés.
 * https://docs.beem.africa/guides/multicountry-sms/index.md
 *
 * Pas de nouvelle tentative automatique : après un délai dépassé, le SMS a pu partir et être facturé.
 */
class BeemSmsSender implements SmsSender
{
    public function send(string $phone, string $message): void
    {
        $config = config('services.sms.beem');
        if (! $config['username'] || ! $config['password'] || ! $config['sender']) {
            throw new SmsNotSent('Beem Africa non configuré (BEEM_SMS_USERNAME / BEEM_SMS_PASSWORD / BEEM_SMS_SENDER).');
        }

        try {
            $response = Http::asForm()->acceptJson()->timeout(15)
                ->post(rtrim($config['base_url'], '/').'/send.json', [
                    'USERNAME' => $config['username'],
                    'PASSWORD' => $config['password'],
                    'DESTADDR' => ltrim($phone, '+'),
                    'SOURCEADDR' => $config['sender'],
                    'SOURCEADDRTON' => 5, // expéditeur alphanumérique
                    // Sans accents : Beem ne documente pas leur encodage, et un SMS mal encodé coûte plus cher.
                    'MESSAGE' => Str::ascii($message),
                    'CHARCODE' => 0,
                ]);
        } catch (ConnectionException $e) {
            throw new SmsNotSent('Beem Africa injoignable.', previous: $e);
        }

        // Beem répond 200 même en cas d'échec : seul le statut « 0 » du message compte.
        $status = $response->json('results.0.status');
        if ($response->failed() || (string) $status !== '0') {
            $detail = match (true) {
                $response->status() === 401 || (string) $status === '10' => 'identifiants refusés',
                (string) $status === '16' => 'crédit épuisé, rechargez le compte',
                default => $response->json('results.0.statustext') ?? $response->json('error') ?? 'réponse inattendue',
            };

            throw new SmsNotSent("Beem Africa (HTTP {$response->status()}, statut ".(is_scalar($status) ? $status : '?').') : '
                .(is_string($detail) ? $detail : json_encode($detail)));
        }
    }
}
