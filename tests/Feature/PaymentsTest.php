<?php

namespace Tests\Feature;

use App\Enums\DueStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\PropertyType;
use App\Enums\UnitType;
use App\Events\PaymentConfirmed;
use App\Livewire\Leases\Create;
use App\Livewire\Leases\Show;
use App\Models\AuditLog;
use App\Models\Due;
use App\Models\Lease;
use App\Models\ManagerAccess;
use App\Models\Payment;
use App\Models\Property;
use App\Models\Receipt;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Rent\LeaseManager;
use App\Services\Rent\PaymentRecorder;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use InvalidArgumentException;
use Livewire\Livewire;
use Tests\TestCase;

class PaymentsTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Lease $lease;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2027-03-10 10:00'));

        $this->owner = User::factory()->create();
        $property = Property::create(['owner_id' => $this->owner->id, 'name' => 'Maison', 'city' => 'Cotonou', 'type' => PropertyType::Maison]);
        $unit = $property->units()->create(['label' => 'Chambre 1', 'type' => UnitType::ChambreSalon, 'default_rent' => 30000]);
        $tenant = Tenant::create(['owner_id' => $this->owner->id, 'name' => 'Koffi', 'phone' => '+2290197000001']);

        // Janvier, février, mars dus : 90 000 F.
        $this->lease = app(LeaseManager::class)->start($unit, $tenant, [
            'rent_amount' => 30000, 'due_day' => 5, 'deposit_amount' => 0, 'advance_months' => 0, 'start_date' => '2027-01-01',
        ]);
        $this->actingAs($this->owner);
    }

    private function recorder(): PaymentRecorder
    {
        return app(PaymentRecorder::class);
    }

    private function statuses(): array
    {
        return Due::orderBy('period')->get()->mapWithKeys(fn ($d) => [$d->period => [$d->status, $d->amount_paid]])->all();
    }

    public function test_partial_cash_payment_leaves_the_rest_due(): void
    {
        $this->recorder()->record($this->lease, 10000, PaymentMethod::Cash, now());

        $this->assertEquals([
            '2027-01' => [DueStatus::Partial, 10000],
            '2027-02' => [DueStatus::Overdue, 0],
            '2027-03' => [DueStatus::Overdue, 0],
        ], $this->statuses());
        $this->assertSame(80000, $this->recorder()->outstanding($this->lease));
    }

    public function test_payment_is_spread_over_the_oldest_dues_first_with_one_receipt_each(): void
    {
        $payments = $this->recorder()->record($this->lease, 45000, PaymentMethod::Cash, now());

        $this->assertCount(2, $payments);
        $this->assertEquals([
            '2027-01' => [DueStatus::Paid, 30000],
            '2027-02' => [DueStatus::Partial, 15000],
            '2027-03' => [DueStatus::Overdue, 0],
        ], $this->statuses());
        $this->assertSame(2, Receipt::count());
        $this->assertTrue(Payment::all()->every(fn ($p) => $p->status === PaymentStatus::Confirmed && $p->confirmed_by === $this->owner->id));
        $this->assertSame('payment.recorded_manually', AuditLog::sole()->action);
    }

    public function test_cannot_pay_more_than_outstanding_or_zero(): void
    {
        foreach ([0, 90001] as $amount) {
            try {
                $this->recorder()->record($this->lease, $amount, PaymentMethod::Cash, now());
                $this->fail("Montant {$amount} accepté");
            } catch (InvalidArgumentException) {
                $this->assertSame(0, Payment::count());
            }
        }
    }

    public function test_full_payment_clears_everything(): void
    {
        $this->recorder()->record($this->lease, 90000, PaymentMethod::MomoDirect, now(), 'MP2703.1234');

        $this->assertSame(0, $this->recorder()->outstanding($this->lease));
        $this->assertSame(['MP2703.1234', 'MP2703.1234#1', 'MP2703.1234#2'], Payment::orderBy('id')->pluck('provider_ref')->all());
    }

    public function test_same_momo_reference_cannot_be_recorded_twice_from_the_screen(): void
    {
        $c = Livewire::test(Show::class, ['lease' => $this->lease])
            ->call('startPayment')->assertSet('amount', '90000')
            ->set('amount', '30000')->set('method', 'momo_direct')->set('reference', 'MP1')
            ->call('recordPayment')->assertHasNoErrors();

        $c->call('startPayment')->set('amount', '30000')->set('method', 'momo_direct')->set('reference', 'MP1')
            ->call('recordPayment')->assertHasErrors('reference');

        $this->assertSame(1, Payment::count());
    }

    public function test_pending_momo_payment_is_confirmed_in_one_click_only_once(): void
    {
        $due = Due::where('period', '2027-01')->sole();
        $payment = $due->payments()->create(['amount' => 30000, 'method' => PaymentMethod::MomoDirect, 'status' => PaymentStatus::Pending]);

        $c = Livewire::test(Show::class, ['lease' => $this->lease])->assertSee('Paiements à confirmer')
            ->call('confirmPayment', $payment->id)
            ->call('confirmPayment', $payment->id); // double clic

        $this->assertSame(PaymentStatus::Confirmed, $payment->fresh()->status);
        $this->assertSame(30000, $due->fresh()->amount_paid);
        $this->assertSame(DueStatus::Paid, $due->fresh()->status);
        $this->assertSame(1, Receipt::count());
        $this->assertSame(1, AuditLog::where('action', 'payment.confirmed_manually')->count());
        $c->assertDontSee('Paiements à confirmer');
    }

    public function test_pending_payment_can_be_rejected(): void
    {
        $due = Due::where('period', '2027-01')->sole();
        $payment = $due->payments()->create(['amount' => 30000, 'method' => PaymentMethod::MomoDirect, 'status' => PaymentStatus::Pending]);

        Livewire::test(Show::class, ['lease' => $this->lease])->call('rejectPayment', $payment->id);

        $this->assertSame(PaymentStatus::Failed, $payment->fresh()->status);
        $this->assertSame(0, $due->fresh()->amount_paid);
        $this->assertSame(0, Receipt::count());
    }

    public function test_pending_payments_show_on_dashboard(): void
    {
        Due::where('period', '2027-01')->sole()->payments()->create(['amount' => 30000, 'method' => PaymentMethod::MomoDirect, 'status' => PaymentStatus::Pending]);

        $this->get('/tableau-de-bord')->assertOk()->assertSee('Paiements MoMo à confirmer')->assertSee('Koffi');
    }

    public function test_payment_form_validation(): void
    {
        Livewire::test(Show::class, ['lease' => $this->lease])
            ->call('startPayment')->set('amount', '')->set('method', 'momo_link')->set('paidAt', '2030-01-01')
            ->call('recordPayment')->assertHasErrors(['amount', 'method', 'paidAt']);
    }

    public function test_manager_with_cash_permission_can_record_but_not_confirm(): void
    {
        $manager = User::factory()->manager()->create();
        ManagerAccess::create(['owner_id' => $this->owner->id, 'manager_id' => $manager->id, 'permissions' => ['payments.cash']]);
        $due = Due::where('period', '2027-01')->sole();
        $pending = $due->payments()->create(['amount' => 1000, 'method' => PaymentMethod::MomoDirect, 'status' => PaymentStatus::Pending]);
        $this->actingAs($manager);

        Livewire::test(Show::class, ['lease' => $this->lease])
            ->call('startPayment')->set('amount', '5000')->call('recordPayment')->assertHasNoErrors();
        $this->assertSame($manager->id, Payment::where('amount', 5000)->sole()->confirmed_by);

        Livewire::test(Show::class, ['lease' => $this->lease])->call('confirmPayment', $pending->id)->assertForbidden();
    }

    public function test_manager_without_permission_cannot_record(): void
    {
        $manager = User::factory()->manager()->create();
        ManagerAccess::create(['owner_id' => $this->owner->id, 'manager_id' => $manager->id, 'permissions' => []]);
        $this->actingAs($manager);

        Livewire::test(Show::class, ['lease' => $this->lease])->call('startPayment')->assertForbidden();
    }

    public function test_lease_page_shows_payments_and_receipts(): void
    {
        $this->recorder()->record($this->lease, 30000, PaymentMethod::Cash, now());

        $this->get("/baux/{$this->lease->id}")->assertOk()->assertSee('Q-2027-000001')->assertSee('Espèces');
    }

    public function test_receipt_button_follows_the_payment_and_says_who_receives_it(): void
    {
        config(['whatsapp.driver' => 'cloud']);
        Event::fake([PaymentConfirmed::class]);
        $this->lease->tenant->update(['whatsapp_opt_in' => true]);

        Livewire::test(Show::class, ['lease' => $this->lease])
            ->call('startPayment')->set('amount', '30000')->call('recordPayment')
            ->assertSee('Quittance créée.')
            ->assertSee('Koffi reçoit la quittance automatiquement sur WhatsApp')
            ->assertSee('Voir la quittance')
            // Deux mois d'un coup : un bouton par mois.
            ->call('startPayment')->set('amount', '60000')->call('recordPayment')
            ->assertSee('2 quittances créées.')
            ->assertSee('Quittance février 2027')->assertSee('Quittance mars 2027');
    }

    public function test_notice_tells_when_the_tenant_will_not_receive_the_receipt(): void
    {
        Livewire::test(Show::class, ['lease' => $this->lease])
            ->call('startPayment')->call('recordPayment')
            ->assertSee("Koffi n'a pas accepté WhatsApp", false)
            ->assertDontSee('reçoit la quittance automatiquement');
    }

    public function test_receipt_buttons_on_each_month_of_lease_and_tenant_pages(): void
    {
        $this->recorder()->record($this->lease, 10000, PaymentMethod::Cash, now());
        $this->recorder()->record($this->lease, 20000, PaymentMethod::Cash, now());

        // Janvier payé en deux fois : deux quittances distinguées par leur montant.
        foreach (["/baux/{$this->lease->id}", "/locataires/{$this->lease->tenant_id}"] as $url) {
            $this->get($url)->assertOk()->assertSee('Quittance 10 000 F')->assertSee('Quittance 20 000 F');
        }
    }

    public function test_assign_a_unit_from_a_tenant(): void
    {
        $property = Property::sole();
        $free = $property->units()->create(['label' => 'Boutique A', 'type' => UnitType::Boutique, 'default_rent' => 50000]);
        $tenant = Tenant::create(['owner_id' => $this->owner->id, 'name' => 'Ama', 'phone' => '+2290197000002']);

        $this->get("/locataires/{$tenant->id}")->assertSee('Attribuer un logement')->assertSee("locataire={$tenant->id}", false);
        $this->get('/locataires')->assertSee('Attribuer un logement');

        Livewire::withQueryParams(['locataire' => $tenant->id])->test(Create::class)
            ->assertSet('tenantMode', 'existing')->assertSet('tenantId', $tenant->id)
            ->set('unitId', $free->id)->assertSet('rentAmount', '50000')
            ->set('startDate', '2027-03-01')
            ->call('save')->assertHasNoErrors();

        $this->assertSame($tenant->id, $free->activeLease()->sole()->tenant_id);
    }

    public function test_encaisser_and_attribuer_buttons_are_visible_everywhere(): void
    {
        $id = $this->lease->id;

        $this->get('/tableau-de-bord')->assertSee("baux/{$id}?encaisser=1", false);
        $this->get('/locataires')->assertSee("baux/{$id}?encaisser=1", false)->assertSee('Attribuer un logement');
        $this->get("/locataires/{$this->lease->tenant_id}")->assertSee("baux/{$id}?encaisser=1", false)->assertSee('Attribuer un logement');
        $this->get("/biens/{$this->lease->unit->property_id}")->assertSee("baux/{$id}?encaisser=1", false);
    }

    public function test_encaisser_link_opens_the_payment_form(): void
    {
        Livewire::withQueryParams(['encaisser' => 1])->test(Show::class, ['lease' => $this->lease])
            ->assertSet('paying', true)->assertSet('amount', '90000');
    }
}
