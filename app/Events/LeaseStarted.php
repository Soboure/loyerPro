<?php

namespace App\Events;

use App\Models\Lease;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/** Un bail vient de commencer : SendWelcomeMessage écrit au locataire. */
class LeaseStarted implements ShouldDispatchAfterCommit
{
    use Dispatchable, SerializesModels;

    public function __construct(public Lease $lease) {}
}
