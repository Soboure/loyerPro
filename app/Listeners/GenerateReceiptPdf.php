<?php

namespace App\Listeners;

use App\Events\PaymentConfirmed;
use App\Services\Receipts\ReceiptPdf;
use Illuminate\Contracts\Queue\ShouldQueue;

class GenerateReceiptPdf implements ShouldQueue
{
    public function handle(PaymentConfirmed $event): void
    {
        app(ReceiptPdf::class)->path($event->receipt);
    }
}
