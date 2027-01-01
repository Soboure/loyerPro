<?php

namespace App\Models;

use App\Enums\BillingCycle;
use App\Enums\SubscriptionPlan;
use App\Enums\SubscriptionStatus;
use App\Models\Concerns\BelongsToOwner;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/** Abonnement d'un propriétaire à LoyerPro. Géré par SubscriptionManager. */
#[Fillable(['owner_id', 'plan', 'billing_cycle', 'units_count', 'amount', 'provider_ref', 'status', 'expires_at'])]
class Subscription extends Model
{
    use BelongsToOwner, HasFactory;

    protected $attributes = ['status' => 'pending', 'billing_cycle' => 'monthly'];

    protected function casts(): array
    {
        return [
            'plan' => SubscriptionPlan::class,
            'billing_cycle' => BillingCycle::class,
            'status' => SubscriptionStatus::class,
            'units_count' => 'integer',
            'amount' => 'integer',
            'expires_at' => 'datetime',
        ];
    }
}
