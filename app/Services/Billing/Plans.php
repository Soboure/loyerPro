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
 * Grille tarifaire (décidée le 27/12/2026, remplace le prix par logement) : prix fixe par mois.
 * - Découverte : gratuit, 2 logements, MoMo direct + confirmation, quittances WhatsApp, tableau de bord ;
 * - Essentiel : 3 000 F, 5 logements + rappels automatiques ;
 * - Pro : 4 000 F, 20 logements + paiement en ligne, 1 gestionnaire, résumé mensuel, exports.
 *   C'est l'offre mise en avant : elle doit rester le meilleur choix pour la plupart des propriétaires ;
 * - Premium : 10 000 F, mêmes fonctions que Pro, logements et gestionnaires illimités (agences, grands parcs).
 * Annuel : 2 mois offerts (10 mois payés).
 */
class Plans
{
    public const FREE_UNITS = 2;

    /** Prix fixe par mois, en FCFA. */
    public const PRICING = [
        'essentiel' => 3000,
        'pro' => 4000,
        'premium' => 10000,
    ];

    /** Nombre maximum de logements (null = illimité). */
    public const MAX_UNITS = [
        'decouverte' => self::FREE_UNITS,
        'essentiel' => 5,
        'pro' => 20,
        'premium' => null,
    ];

    /** Nombre maximum de gestionnaires (null = illimité). */
    public const MAX_MANAGERS = [
        'decouverte' => 0,
        'essentiel' => 0,
        'pro' => 1,
        'premium' => null,
    ];

    public const FEATURES = [
        'decouverte' => [],
        'essentiel' => ['reminders'],
        'pro' => ['reminders', 'monthly_summary', 'exports', 'online_payments', 'managers'],
        'premium' => ['reminders', 'monthly_summary', 'exports', 'online_payments', 'managers'],
    ];

    /** Offre mise en avant sur la page d'accueil et la page Abonnement. */
    public const RECOMMENDED = 'pro';

    /**
     * Textes des offres payantes, communs à la page d'accueil et à la page Abonnement.
     * Les lignes suivent le même ordre partout pour comparer d'un coup d'œil ; « missing » = non inclus.
     */
    public const CARDS = [
        'essentiel' => [
            'tagline' => 'Pour ne plus relancer à la main',
            'points' => ["Jusqu'à 5 logements", 'Quittances sur WhatsApp', 'Rappels automatiques aux locataires'],
            'missing' => ['Paiement en ligne', 'Gestionnaire sur place', 'Résumé chaque mois', 'Exports PDF et Excel'],
        ],
        'pro' => [
            'tagline' => 'Pour tout gérer, même à distance',
            'points' => ["Jusqu'à 20 logements", 'Quittances sur WhatsApp', 'Rappels automatiques aux locataires', 'Paiement en ligne (FedaPay, KKiaPay)', '1 gestionnaire sur place', 'Résumé chaque mois', 'Exports PDF et Excel'],
            'missing' => [],
        ],
        'premium' => [
            'tagline' => 'Pour les agences et plus de 20 logements',
            'points' => ['Logements illimités', 'Quittances sur WhatsApp', 'Rappels automatiques aux locataires', 'Paiement en ligne (FedaPay, KKiaPay)', 'Gestionnaires illimités', 'Résumé chaque mois', 'Exports PDF et Excel'],
            'missing' => [],
        ],
    ];

    public const FEATURE_LABELS = [
        'reminders' => 'Rappels WhatsApp automatiques',
        'monthly_summary' => 'Résumé mensuel',
        'exports' => 'Exports PDF / Excel',
        'online_payments' => 'Paiement en ligne (FedaPay / KKiaPay)',
        'managers' => 'Gestionnaire délégué',
    ];

    public static function price(SubscriptionPlan $plan, BillingCycle $cycle = BillingCycle::Monthly): int
    {
        if ($plan === SubscriptionPlan::Decouverte) {
            return 0;
        }

        $monthly = self::PRICING[$plan->value];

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
     * Un compte qui dépasse déjà la limite de son plan garde tous ses logements :
     * on bloque seulement l'ajout d'un nouveau.
     */
    public static function canAddUnit(int $ownerId): bool
    {
        return self::fits(self::planFor($ownerId), self::unitsCount($ownerId) + 1);
    }

    public static function fits(SubscriptionPlan $plan, int $units): bool
    {
        $max = self::MAX_UNITS[$plan->value];

        return $max === null || $units <= $max;
    }

    /**
     * Offre à conseiller pour ce nombre de logements : l'offre recommandée, ou Premium au-delà de sa limite.
     */
    public static function suggestedFor(int $units): SubscriptionPlan
    {
        $recommended = SubscriptionPlan::from(self::RECOMMENDED);

        return self::fits($recommended, $units) ? $recommended : SubscriptionPlan::Premium;
    }

    public static function canAddManager(int $ownerId): bool
    {
        $max = self::MAX_MANAGERS[self::planFor($ownerId)->value];

        return $max === null
            || ManagerAccess::withoutGlobalScopes()->where('owner_id', $ownerId)->count() < $max;
    }
}
