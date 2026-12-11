<?php

namespace App\Services\Notifications;

use App\Enums\DueStatus;
use App\Enums\LeaseStatus;
use App\Enums\NotificationKind;
use App\Http\Controllers\ReceiptController;
use App\Models\Due;
use App\Models\Lease;
use App\Models\Payment;
use App\Models\Receipt;
use App\Models\User;
use App\Services\Billing\Plans;
use App\Support\PayLink;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;

/**
 * Messages WhatsApp métier : bienvenue, rappels, quittance, paiement reçu, résumé mensuel.
 * Le locataire ne reçoit rien sans consentement (whatsapp_opt_in) ; il peut répondre STOP.
 */
class RentMessages
{
    /** Décalage (jours après l'échéance) → type de rappel. */
    public const REMINDERS = [
        -3 => NotificationKind::ReminderJMinus3,
        0 => NotificationKind::ReminderJ,
        3 => NotificationKind::ReminderJPlus3,
        7 => NotificationKind::ReminderJPlus7,
    ];

    public function __construct(private Messenger $messenger) {}

    public static function money(int $amount): string
    {
        return number_format($amount, 0, ',', ' ');
    }

    public static function month(string $period): string
    {
        return Carbon::createFromFormat('!Y-m', $period)->translatedFormat('F Y');
    }

    public function welcome(Lease $lease): void
    {
        $lease->loadMissing('tenant', 'unit.property', 'owner');
        if (! $lease->tenant->whatsapp_opt_in) {
            return;
        }

        $this->messenger->send(NotificationKind::Welcome, $lease->tenant->phone, $lease->owner_id, [
            $lease->tenant->name,
            $lease->owner->name,
            $lease->unit->label.', '.$lease->unit->property->name,
            PayLink::for($lease),
        ], "welcome:{$lease->id}");
    }

    /**
     * Passage quotidien (8 h) : échéances dépassées → « en retard », puis rappels J-3, J, J+3, J+7.
     *
     * @return array{overdue:int, reminders:int}
     */
    public function daily(?CarbonImmutable $today = null): array
    {
        $today ??= CarbonImmutable::today();

        $overdue = Due::withoutGlobalScopes()
            ->whereIn('status', [DueStatus::Upcoming, DueStatus::Partial])
            ->whereColumn('amount_paid', '<', 'amount')
            ->whereDate('due_date', '<', $today)
            ->update(['status' => DueStatus::Overdue, 'updated_at' => now()]);

        $reminders = 0;
        $dates = collect(self::REMINDERS)->keys()->map(fn ($offset) => $today->subDays($offset)->toDateString());

        Due::withoutGlobalScopes()
            ->with(['lease' => fn ($q) => $q->withoutGlobalScopes()->with(['tenant' => fn ($q) => $q->withoutGlobalScopes()])])
            ->whereColumn('amount_paid', '<', 'amount')
            ->where(fn ($q) => $dates->each(fn ($date) => $q->orWhereDate('due_date', $date)))
            ->each(function (Due $due) use ($today, &$reminders) {
                $lease = $due->lease;
                if (! $lease || $lease->status !== LeaseStatus::Active || ! $lease->tenant?->whatsapp_opt_in) {
                    return;
                }
                if (! $this->ownerAllows($lease->owner_id, 'reminders')) {
                    return;
                }

                $offset = (int) $due->due_date->diffInDays($today, false);
                $kind = self::REMINDERS[$offset] ?? null;
                if (! $kind) {
                    return;
                }

                $sent = $this->messenger->send($kind, $lease->tenant->phone, $lease->owner_id, [
                    $lease->tenant->name,
                    self::month($due->period),
                    self::money($due->remaining()),
                    $due->due_date->translatedFormat('j F'),
                    PayLink::for($lease),
                ], "due:{$due->id}:{$kind->value}", $due->id);

                if ($sent) {
                    $reminders++;
                }
            });

        return ['overdue' => $overdue, 'reminders' => $reminders];
    }

    /** Quittance PDF au locataire + notification au propriétaire, après un paiement confirmé. */
    public function paymentConfirmed(Payment $payment, Receipt $receipt): void
    {
        $payment = Payment::withoutGlobalScopes()->with([
            'due' => fn ($q) => $q->withoutGlobalScopes(),
            'due.lease' => fn ($q) => $q->withoutGlobalScopes(),
            'due.lease.tenant' => fn ($q) => $q->withoutGlobalScopes(),
            'due.lease.unit' => fn ($q) => $q->withoutGlobalScopes(),
            'due.lease.owner',
        ])->find($payment->id);
        $due = $payment->due;
        $lease = $due->lease;

        if ($lease->tenant->whatsapp_opt_in) {
            $this->messenger->send(NotificationKind::Receipt, $lease->tenant->phone, $lease->owner_id, [
                $lease->tenant->name,
                self::money($payment->amount),
                self::month($due->period),
                $receipt->number,
            ], "receipt:{$receipt->id}", $due->id, [
                'link' => ReceiptController::publicUrl($receipt),
                'filename' => "quittance-{$receipt->number}.pdf",
            ]);
        }

        $this->messenger->send(NotificationKind::PaymentOwner, $lease->owner->phone, $lease->owner_id, [
            $lease->tenant->name,
            self::money($payment->amount),
            self::month($due->period),
            $lease->unit->label,
            self::money($due->remaining()),
        ], "payment_owner:{$payment->id}", $due->id);
    }

    /** Résumé mensuel (le 10 à 9 h) : recouvrement du mois et arriérés par locataire. */
    public function monthlySummary(User $owner, CarbonImmutable $month): bool
    {
        if (! $this->ownerAllows($owner->id, 'monthly_summary')) {
            return false;
        }

        $period = $month->format('Y-m');
        $dues = Due::withoutGlobalScopes()->where('owner_id', $owner->id)->where('period', $period)->get(['amount', 'amount_paid']);
        if ($dues->isEmpty()) {
            return false;
        }

        $expected = (int) $dues->sum('amount');
        $collected = (int) $dues->sum('amount_paid');

        $late = Due::withoutGlobalScopes()
            ->with(['lease' => fn ($q) => $q->withoutGlobalScopes()->with(['tenant' => fn ($q) => $q->withoutGlobalScopes()])])
            ->where('owner_id', $owner->id)
            ->whereColumn('amount_paid', '<', 'amount')
            ->whereDate('due_date', '<', today())
            ->get()
            ->groupBy(fn ($d) => $d->lease->tenant->name)
            ->map(fn ($items) => (int) $items->sum(fn ($d) => $d->remaining()))
            ->sortDesc();

        $list = $late->isEmpty() ? 'personne 👍' : $late->take(8)->map(fn ($amount, $name) => "{$name} ".self::money($amount).' F')->implode(' ; ');

        return (bool) $this->messenger->send(NotificationKind::MonthlySummary, $owner->phone, $owner->id, [
            self::month($period),
            self::money($collected),
            self::money($expected),
            (string) ($expected > 0 ? (int) round($collected * 100 / $expected) : 0),
            self::money((int) $late->sum()),
            $list,
        ], "summary:{$owner->id}:{$period}");
    }

    /** Fonctions réservées à certains abonnements (voir App\Services\Billing\Plans). */
    private function ownerAllows(int $ownerId, string $feature): bool
    {
        if (! class_exists(Plans::class)) {
            return true;
        }

        return Plans::ownerHas($ownerId, $feature);
    }
}
