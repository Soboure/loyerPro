<?php

namespace Tests;

use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Les tests n'ont pas besoin des assets compilés par Vite.
        $this->withoutVite();
    }

    /** Abonnement actif pour tester les fonctions payantes. */
    protected function givePlan(User $owner, string $plan = 'pro'): Subscription
    {
        return Subscription::withoutGlobalScopes()->create([
            'owner_id' => $owner->id, 'plan' => $plan, 'billing_cycle' => 'monthly',
            'units_count' => 1, 'amount' => 5000, 'status' => 'active', 'expires_at' => now()->addYears(5),
        ]);
    }
}
