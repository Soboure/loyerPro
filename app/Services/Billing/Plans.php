<?php

namespace App\Services\Billing;

use App\Enums\BillingCycle;
use App\Enums\SubscriptionPlan;
use App\Enums\SubscriptionStatus;
use App\Models\ManagerAccess;
use App\Models\Subscription;
use App\Models\Unit;
use App\Models\User;

/**
 * Grille tarifaire (cahier des charges) :
 * - Découverte : gratuit, 2 logements (3 dans la v1 du cahier des charges, réduit le 20/12/2026), MoMo direct + confirmation, quittances WhatsApp, tableau de bord ;
 * - Essentiel : 500 F / logement / mois (min. 2 500 F) + rappels automatiques, résumé mensuel, exports ;
 * - Pro : 800 F / logement / mois (min. 5 000 F) + lien de paiement connecté, gestionnaire délégué.
 * Annuel : 2 mois offerts (10 mois payés).
 */
class Plans
{
    public const FREE_UNITS = 2;

    public const PRICING = [
        'essentiel' => ['per_unit' => 500, 'minimum' => 2500],
        'pro' => ['per_unit' => 800, 'minimum' => 5000],
    ];

    public const FEATURES = [
        'decouverte' => [],
        'essentiel' => ['reminders', 'monthly_summary', 'exports'],
        'pro' => ['reminders', 'monthly_summary', 'exports', 'online_payments', 'managers'],
    ];

    public const FEATURE_LABELS = [
        'reminders' => 'Rappels WhatsApp automatiques',
        'monthly_summary' => 'Résumé mensuel',
        'exports' => 'Exports PDF / Excel',
        'online_payments' => 'Paiement en ligne (FedaPay / KKiaPay)',
        'managers' => 'Gestionnaire délégué',
    ];

    public static function price(SubscriptionPlan $plan, int $units, BillingCycle $cycle = BillingCycle::Monthly): int
    {
        if ($plan === SubscriptionPlan::Decouverte) {
            return 0;
        }

        $p = self::PRICING[$plan->value];
        $monthly = max(max($units, 1) * $p['per_unit'], $p['minimum']);

        return $cycle === BillingCycle::Yearly ? $monthly * 10 : $monthly;
    }

    public static function activeSubscription(int $ownerId): ?Subscription
    {
        return Subscription::withoutGlobalScopes()
            ->where('owner_id', $ownerId)
            ->where('status', SubscriptionStatus::Active)
            ->where('expires_at', '>', now())
            ->latest('expires_at')
            ->first();
    }

    public static function planFor(int $ownerId): SubscriptionPlan
    {
        return self::activeSubscription($ownerId)?->plan ?? SubscriptionPlan::Decouverte;
    }

    public static function ownerHas(int $ownerId, string $feature): bool
    {
        return in_array($feature, self::FEATURES[self::planFor($ownerId)->value], true);
    }

    /** Pour l'utilisateur connecté : un gestionnaire hérite des droits de ses propriétaires. */
    public static function userHas(User $user, string $feature): bool
    {
        if ($user->isAdmin()) {
            return true;
        }
        if ($user->isManager()) {
            return ManagerAccess::withoutGlobalScopes()->where('manager_id', $user->id)->pluck('owner_id')
                ->contains(fn ($ownerId) => self::ownerHas($ownerId, $feature));
        }

        return self::ownerHas($user->id, $feature);
    }

    public static function unitsCount(int $ownerId): int
    {
        return Unit::withoutGlobalScopes()->where('owner_id', $ownerId)->count();
    }

    /**
     * Découverte : 2 logements maximum. Les comptes gratuits créés avant la baisse (3 logements)
     * gardent tous leurs logements : on bloque seulement l'ajout d'un nouveau.
     */
    public static function canAddUnit(int $ownerId): bool
    {
        return self::planFor($ownerId) !== SubscriptionPlan::Decouverte || self::unitsCount($ownerId) < self::FREE_UNITS;
    }
}
