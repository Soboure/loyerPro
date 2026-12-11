<?php

namespace App\Livewire\Admin;

use App\Enums\BillingCycle;
use App\Enums\NotificationStatus;
use App\Enums\SubscriptionPlan;
use App\Enums\SubscriptionStatus;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Notification;
use App\Models\Payment;
use App\Models\Subscription;
use App\Models\Unit;
use App\Models\User;
use App\Services\Billing\Plans;
use App\Services\Notifications\Messenger;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Back-office super-admin : propriétaires, abonnements, messages. */
#[Title('Admin')]
class Dashboard extends Component
{
    use WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    public ?string $notice = null;

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    /** Support : offrir un mois d'un plan payant (geste commercial, test, paiement reçu hors ligne). */
    public function offer(int $ownerId, string $plan): void
    {
        $plan = SubscriptionPlan::from($plan);
        abort_if($plan === SubscriptionPlan::Decouverte, 422);
        $owner = User::where('role', UserRole::Owner)->findOrFail($ownerId);

        $current = Plans::activeSubscription($owner->id);
        $start = $current && $current->plan === $plan ? $current->expires_at : now();
        if ($current && $current->plan !== $plan) {
            $current->update(['status' => SubscriptionStatus::Cancelled]);
        }

        $sub = Subscription::withoutGlobalScopes()->create([
            'owner_id' => $owner->id,
            'plan' => $plan,
            'billing_cycle' => BillingCycle::Monthly,
            'units_count' => max(Plans::unitsCount($owner->id), 1),
            'amount' => 0,
            'status' => SubscriptionStatus::Active,
            'expires_at' => $start->copy()->addMonth(),
        ]);
        AuditLog::record('admin.subscription_offered', $sub, ['plan' => $plan->value]);

        $this->notice = "1 mois {$plan->label()} offert à {$owner->name}.";
    }

    public function retry(int $notificationId, Messenger $messenger): void
    {
        $messenger->deliver(Notification::withoutGlobalScopes()->findOrFail($notificationId));
    }

    public function render()
    {
        $active = Subscription::withoutGlobalScopes()->where('status', SubscriptionStatus::Active)->where('expires_at', '>', now())->get();
        $mrr = (int) $active->sum(fn ($s) => $s->billing_cycle === BillingCycle::Yearly ? intdiv($s->amount, 12) : $s->amount);

        $owners = User::where('role', UserRole::Owner)
            ->when($this->search, fn ($q) => $q->where(fn ($q) => $q->where('name', 'like', "%{$this->search}%")->orWhere('phone', 'like', "%{$this->search}%")))
            ->latest('id')
            ->paginate(20);

        $unitCounts = Unit::withoutGlobalScopes()->whereIn('owner_id', $owners->pluck('id'))->selectRaw('owner_id, count(*) as c')->groupBy('owner_id')->pluck('c', 'owner_id');

        return view('livewire.admin.dashboard', [
            'stats' => [
                'Propriétaires' => User::where('role', UserRole::Owner)->count(),
                'Logements' => Unit::withoutGlobalScopes()->count(),
                'Abonnés payants' => $active->where('amount', '>', 0)->count(),
                'Revenu mensuel (F)' => number_format($mrr, 0, ',', ' '),
                'Loyers encaissés ce mois (F)' => number_format((int) Payment::withoutGlobalScopes()->where('status', 'confirmed')->where('paid_at', '>=', now()->startOfMonth())->sum('amount'), 0, ',', ' '),
                'Messages WhatsApp ce mois' => Notification::withoutGlobalScopes()->where('created_at', '>=', now()->startOfMonth())->count(),
            ],
            'owners' => $owners,
            'unitCounts' => $unitCounts,
            'plans' => $owners->getCollection()->mapWithKeys(fn ($o) => [$o->id => Plans::activeSubscription($o->id)]),
            'failed' => Notification::withoutGlobalScopes()->where('status', NotificationStatus::Failed)->latest('id')->take(10)->get(),
        ]);
    }
}
