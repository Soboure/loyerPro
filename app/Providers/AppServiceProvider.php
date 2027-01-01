<?php

namespace App\Providers;

use App\Contracts\SmsSender;
use App\Contracts\WhatsAppSender;
use App\Services\Sms\BeemSmsSender;
use App\Services\Sms\KyaSmsSender;
use App\Services\Sms\LogSmsSender;
use App\Services\Sms\ScreenSmsSender;
use App\Services\WhatsApp\CloudWhatsAppSender;
use App\Services\WhatsApp\LogWhatsAppSender;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(SmsSender::class, fn () => match (config('services.sms.driver')) {
            'log' => new LogSmsSender,
            'screen' => new ScreenSmsSender,
            'beem' => new BeemSmsSender,
            'kya' => new KyaSmsSender,
            default => throw new InvalidArgumentException('Driver SMS inconnu : '.config('services.sms.driver')),
        });

        $this->app->bind(WhatsAppSender::class, fn () => match (config('whatsapp.driver')) {
            'log' => new LogWhatsAppSender,
            'cloud' => new CloudWhatsAppSender,
            default => throw new InvalidArgumentException('Driver WhatsApp inconnu : '.config('whatsapp.driver')),
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Noms des mois en français (« décembre 2026 »).
        Carbon::setLocale(config('app.locale'));

        // Production : toutes les URL générées (liens WhatsApp, webhooks) en HTTPS.
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }
    }
}
