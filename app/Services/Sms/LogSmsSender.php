<?php

namespace App\Services\Sms;

use App\Contracts\SmsSender;
use Illuminate\Support\Facades\Log;

/**
 * Driver de développement : le SMS est écrit dans storage/logs/laravel.log
 * (visible dans le terminal de `composer run dev`). N'envoie rien.
 */
class LogSmsSender implements SmsSender
{
    public function send(string $phone, string $message): void
    {
        Log::info("[SMS] à {$phone} : {$message}");
    }
}
