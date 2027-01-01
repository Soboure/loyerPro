<?php

namespace App\Policies;

use App\Models\Lease;
use App\Models\User;

/** Droits sur un bail : règle commune (OwnedPolicy), plus les encaissements que le propriétaire peut déléguer. */
class LeasePolicy extends OwnedPolicy
{
    /** Encaisser : le propriétaire, ou un gestionnaire ayant la permission « payments.cash ». */
    public function recordPayment(User $user, Lease $lease): bool
    {
        return $this->owns($user, $lease) || $this->access($user, $lease)?->allows('payments.cash') === true;
    }

    /** Confirmer ou rejeter un paiement MoMo déclaré : propriétaire, ou gestionnaire « payments.confirm ». */
    public function confirmPayment(User $user, Lease $lease): bool
    {
        return $this->owns($user, $lease) || $this->access($user, $lease)?->allows('payments.confirm') === true;
    }
}
