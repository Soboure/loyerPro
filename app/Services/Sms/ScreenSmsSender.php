<?php

namespace App\Services\Sms;

use App\Contracts\SmsSender;
use Illuminate\Support\Facades\Log;

/**
 * Driver pour un serveur de TEST en ligne : rien n'est envoyé, le SMS est écrit dans le journal
 * et affiché à l'écran (composant <x-ui.test-sms />), pour tester l'inscription sans fournisseur SMS.
 * Ne jamais l'utiliser avec de vrais utilisateurs : n'importe qui verrait le code.
 */
class ScreenSmsSender implements SmsSender
{
    public function send(string $phone, string $message): void
    {
        Log::info("[SMS] à {$phone} : {$message}");

        if (app()->bound('session')) {
            session()->now('test_sms', $message);
        }
    }
}
