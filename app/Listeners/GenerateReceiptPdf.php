<?php

namespace App\Listeners;

use App\Events\PaymentConfirmed;
use App\Services\Receipts\ReceiptPdf;
use Illuminate\Contracts\Queue\ShouldQueue;

/** Paiement confirmé : prépare le PDF du reçu (en file d'attente). */
class GenerateReceiptPdf implements ShouldQueue
{
    public function handle(PaymentConfirmed $event): void
    {
        app(ReceiptPdf::class)->path($event->receipt);
    }
}
