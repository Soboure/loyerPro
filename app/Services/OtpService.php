<?php

namespace App\Services;

use App\Contracts\SmsSender;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Codes à usage unique envoyés par SMS.
 *
 * Le code n'est jamais stocké en clair (HMAC avec APP_KEY), expire après 10 minutes
 * et devient invalide après 5 essais. L'envoi est limité à 3 SMS par numéro
 * et par tranche de 10 minutes.
 */
class OtpService
{
    public const TTL_SECONDS = 600;

    public const MAX_ATTEMPTS = 5;

    public const MAX_SENDS = 3;

    public function __construct(private SmsSender $sms) {}

    /**
     * Envoie un code. Retourne false si la limite d'envoi est atteinte.
     */
    public function send(string $phone, string $purpose): bool
    {
        $limiterKey = $this->limiterKey($phone, $purpose);

        if (RateLimiter::tooManyAttempts($limiterKey, self::MAX_SENDS)) {
            return false;
        }

        RateLimiter::hit($limiterKey, self::TTL_SECONDS);

        $code = (string) random_int(100000, 999999);

        Cache::put($this->cacheKey($phone, $purpose), [
            'hash' => $this->hash($code),
            'attempts' => 0,
        ], self::TTL_SECONDS);

        $this->sms->send($phone, "LoyerPro : votre code est {$code}. Il expire dans 10 minutes. Ne le communiquez à personne.");

        return true;
    }

    public function verify(string $phone, string $purpose, string $code): bool
    {
        $key = $this->cacheKey($phone, $purpose);
        $entry = Cache::get($key);

        if (! $entry || $entry['attempts'] >= self::MAX_ATTEMPTS) {
            return false;
        }

        if (hash_equals($entry['hash'], $this->hash(trim($code)))) {
            Cache::forget($key);

            return true;
        }

        $entry['attempts']++;
        Cache::put($key, $entry, self::TTL_SECONDS);

        return false;
    }

    /** Secondes avant de pouvoir redemander un code. */
    public function availableIn(string $phone, string $purpose): int
    {
        return RateLimiter::availableIn($this->limiterKey($phone, $purpose));
    }

    private function hash(string $code): string
    {
        return hash_hmac('sha256', $code, config('app.key'));
    }

    private function cacheKey(string $phone, string $purpose): string
    {
        return "otp:{$purpose}:{$phone}";
    }

    private function limiterKey(string $phone, string $purpose): string
    {
        return "otp-send:{$purpose}:{$phone}";
    }
}
