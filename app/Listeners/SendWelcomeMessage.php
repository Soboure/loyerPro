<?php

namespace App\Listeners;

use App\Events\LeaseStarted;
use App\Services\Notifications\RentMessages;
use Illuminate\Contracts\Queue\ShouldQueue;

class SendWelcomeMessage implements ShouldQueue
{
    public function __construct(private RentMessages $messages) {}

    public function handle(LeaseStarted $event): void
    {
        $this->messages->welcome($event->lease);
    }
}
