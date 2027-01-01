<?php

namespace App\Services;

use App\Contracts\SmsSender;
use App\Exceptions\SmsNotSent;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Codes à usage unique envoyés par SMS.
 *
 * Le code n'est jamais stocké en clair (HMAC avec APP_KEY), expire après 10 minutes
 * et devient invalide après 5 essais. L'envoi est limité à 3 SMS par numéro
 * et par tranche de 10 minutes, et à 20 par heure et par adresse IP (chaque SMS est payant).
 */
class OtpService
{
    public const TTL_SECONDS = 600;

    public const MAX_ATTEMPTS = 5;

    public const MAX_SENDS = 3;

    // Large, car plusieurs abonnés mobiles peuvent partager une même adresse IP.
    public const MAX_SENDS_PER_IP = 20;

    public const IP_WINDOW_SECONDS = 3600;

    public function __construct(private SmsSender $sms) {}

    /**
     * Envoie un code. Retourne false si la limite d'envoi est atteinte.
     *
     * @throws SmsNotSent si le fournisseur SMS n'accepte pas le message
     */
    public function send(string $phone, string $purpose): bool
    {
        $limiterKey = $this->limiterKey($phone, $purpose);

        if (RateLimiter::tooManyAttempts($limiterKey, self::MAX_SENDS)
            || RateLimiter::tooManyAttempts($this->ipLimiterKey(), self::MAX_SENDS_PER_IP)) {
            return false;
        }

        RateLimiter::hit($limiterKey, self::TTL_SECONDS);
        RateLimiter::hit($this->ipLimiterKey(), self::IP_WINDOW_SECONDS);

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
        return max(
            RateLimiter::tooManyAttempts($this->limiterKey($phone, $purpose), self::MAX_SENDS)
                ? RateLimiter::availableIn($this->limiterKey($phone, $purpose)) : 0,
            RateLimiter::tooManyAttempts($this->ipLimiterKey(), self::MAX_SENDS_PER_IP)
                ? RateLimiter::availableIn($this->ipLimiterKey()) : 0,
        );
    }

    private function hash(string $code): string
    {
        return hash_hmac('sha256', $code, config('app.key'));
    }

    private function cacheKey(string $phone, string $purpose): string
    {
        return "otp:{$purpose}:{$phone}";
    }

    private function ipLimiterKey(): string
    {
        return 'otp-send-ip:'.request()->ip();
    }

    private function limiterKey(string $phone, string $purpose): string
    {
        return "otp-send:{$purpose}:{$phone}";
    }
}
