<?php

namespace App\Listeners;

use App\Events\LeaseStarted;
use App\Services\Notifications\RentMessages;
use Illuminate\Contracts\Queue\ShouldQueue;

/** Nouveau bail : message de bienvenue WhatsApp avec le lien de paiement (en file d'attente). */
class SendWelcomeMessage implements ShouldQueue
{
    public function __construct(private RentMessages $messages) {}

    public function handle(LeaseStarted $event): void
    {
        $this->messages->welcome($event->lease);
    }
}
