<?php

namespace App\Events;

use App\Models\Payment;
use App\Models\Receipt;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Un paiement vient d'être confirmé (saisie, clic « J'ai reçu l'argent » ou webhook).
 * Les écouteurs génèrent la quittance PDF et préviennent locataire et propriétaire.
 * Déclenché après la validation de la transaction en base.
 */
class PaymentConfirmed implements ShouldDispatchAfterCommit
{
    use Dispatchable, SerializesModels;

    public function __construct(public Payment $payment, public Receipt $receipt) {}
}
