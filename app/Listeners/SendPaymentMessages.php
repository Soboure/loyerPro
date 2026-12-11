<?php

namespace App\Listeners;

use App\Events\PaymentConfirmed;
use App\Services\Notifications\RentMessages;
use Illuminate\Contracts\Queue\ShouldQueue;

/** Quittance PDF au locataire (WhatsApp) + notification de paiement au propriétaire. */
class SendPaymentMessages implements ShouldQueue
{
    public function __construct(private RentMessages $messages) {}

    public function handle(PaymentConfirmed $event): void
    {
        $this->messages->paymentConfirmed($event->payment, $event->receipt);
    }
}
