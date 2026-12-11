<?php

namespace App\Support;

use App\Models\Lease;
use Illuminate\Support\Facades\URL;

/**
 * Lien de paiement du locataire, sans compte : URL signée par bail, valable 90 jours.
 * La page montre toujours ce qui reste dû, donc le même lien sert chaque mois.
 */
class PayLink
{
    public static function for(Lease $lease): string
    {
        return URL::temporarySignedRoute('pay.show', now()->addDays(90), ['lease' => $lease->id]);
    }
}
