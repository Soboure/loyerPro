<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\URL;

/**
 * Lien signé pour choisir son mot de passe sans code SMS, valable 7 jours et une seule fois.
 * Sert à l'invitation d'un gestionnaire et à la commande `loyerpro:mot-de-passe`.
 *
 * Quiconque a le lien prend le compte : ne jamais l'afficher à un visiteur non connecté.
 */
class PasswordLink
{
    public static function for(User $user): string
    {
        return URL::temporarySignedRoute('password.choose', now()->addDays(7), ['user' => $user, 'version' => self::version($user)]);
    }

    /** Empreinte du mot de passe actuel : dès qu'il change, les anciens liens ne marchent plus. */
    public static function version(User $user): string
    {
        return substr(hash_hmac('sha256', $user->id.'|'.$user->password, config('app.key')), 0, 32);
    }
}
