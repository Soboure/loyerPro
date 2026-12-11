<?php

namespace Tests\Feature;

use App\Enums\DueStatus;
use App\Enums\LeaseStatus;
use App\Enums\PropertyType;
use App\Enums\UnitStatus;
use App\Enums\UnitType;
use App\Livewire\Leases\Create;
use App\Livewire\Leases\Show;
use App\Livewire\Tenants\Index as TenantsIndex;
use App\Models\Due;
use App\Models\Lease;
use App\Models\Property;
use App\Models\Receipt;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use App\Services\Rent\DueGenerator;
use App\Services\Rent\LeaseManager;
use Carbon\CarbonImmutable;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class LeasesTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Unit $unit;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2027-03-10 10:00'));

        $this->owner = User::factory()->create();
        $property = Property::create(['owner_id' => $this->owner->id, 'name' => 'Maison', 'city' => 'Cotonou', 'type' => PropertyType::Maison]);
        $this->unit = $property->units()->create(['label' => 'Chambre 1', 'type' => UnitType::ChambreSalon, 'default_rent' => 30000]);
    }

    private function tenant(string $phone = '+2290197000001'): Tenant
    {
        return Tenant::create(['owner_id' => $this->owner->id, 'name' => 'Koffi', 'phone' => $phone]);
    }

    private function startLease(array $overrides = []): Lease
    {
        return app(LeaseManager::class)->start($this->unit, $this->tenant(), $overrides + [
            'rent_amount' => 30000, 'due_day' => 5, 'deposit_amount' => 60000, 'advance_months' => 0, 'start_date' => '2027-03-01',
        ]);
    }

    public function test_starting_a_lease_occupies_the_unit_and_creates_the_current_due(): void
    {
        $lease = $this->startLease();

        $this->assertSame(UnitStatus::Occupied, $this->unit->fresh()->status);
        $due = Due::sole();
        $this->assertSame('2027-03', $due->period);
        $this->assertSame(30000, $due->amount);
        $this->assertSame('2027-03-05', $due->due_date->toDateString());
        $this->assertSame(DueStatus::Overdue, $due->status); // le 5 est passé (on est le 10)
        $this->assertSame($this->owner->id, $due->owner_id);
        $this->assertSame(LeaseStatus::Active, $lease->status);
    }

    public function test_lease_started_in_the_past_gets_every_month_until_now(): void
    {
        $this->startLease(['start_date' => '2026-12-20']);

        $this->assertSame(['2026-12', '2027-01', '2027-02', '2027-03'], Due::orderBy('period')->pluck('period')->all());
        // Premier mois : jamais dû avant l'entrée dans les lieux.
        $this->assertSame('2026-12-20', Due::where('period', '2026-12')->value('due_date')->toDateString());
    }

    public function test_advance_months_are_paid_dues_with_receipts(): void
    {
        $this->startLease(['advance_months' => 3]);

        $dues = Due::orderBy('period')->get();
        $this->assertSame(['2027-03', '2027-04', '2027-05'], $dues->pluck('period')->all());
        $this->assertTrue($dues->every(fn ($d) => $d->status === DueStatus::Paid && $d->amount_paid === 30000));
        $this->assertSame(['Q-2027-000001', 'Q-2027-000002', 'Q-2027-000003'], Receipt::orderBy('number')->pluck('number')->all());
    }

    public function test_monthly_generation_is_idempotent_and_skips_advance_months(): void
    {
        $this->startLease(['advance_months' => 2]);
        $generator = app(DueGenerator::class);

        $this->assertSame(0, $generator->generateForMonth(CarbonImmutable::parse('2027-04-01'))); // déjà payé d'avance
        $this->assertSame(1, $generator->generateForMonth(CarbonImmutable::parse('2027-05-01')));
        $this->assertSame(0, $generator->generateForMonth(CarbonImmutable::parse('2027-05-01')));

        $may = Due::where('period', '2027-05')->sole();
        $this->assertSame(DueStatus::Upcoming, $may->status);
        $this->assertSame(3, Due::count());
    }

    public function test_generation_ignores_ended_and_future_leases(): void
    {
        $lease = $this->startLease();
        app(LeaseManager::class)->end($lease, CarbonImmutable::parse('2027-03-31'));

        $this->assertSame(0, app(DueGenerator::class)->generateForMonth(CarbonImmutable::parse('2027-04-01')));
    }

    public function test_artisan_command_generates_the_month_for_all_owners(): void
    {
        $this->startLease();
        $other = User::factory()->create();
        $p = Property::create(['owner_id' => $other->id, 'name' => 'Autre', 'city' => 'Calavi', 'type' => PropertyType::Maison]);
        $u = $p->units()->create(['label' => 'B1', 'type' => UnitType::Boutique, 'default_rent' => 50000]);
        $t = Tenant::create(['owner_id' => $other->id, 'name' => 'Ama', 'phone' => '+2290197000002']);
        app(LeaseManager::class)->start($u, $t, ['rent_amount' => 50000, 'due_day' => 1, 'deposit_amount' => 0, 'advance_months' => 0, 'start_date' => '2027-02-01']);

        $this->artisan('loyers:echeances', ['--mois' => '2027-04'])->expectsOutputToContain('2 échéance(s)')->assertSuccessful();
        $this->artisan('loyers:echeances', ['--mois' => '2027-04'])->expectsOutputToContain('0 échéance(s)')->assertSuccessful();
        $this->artisan('loyers:echeances', ['--mois' => 'avril'])->assertFailed();
    }

    public function test_command_is_scheduled_on_the_first_at_six(): void
    {
        $event = collect(app(Schedule::class)->events())
            ->first(fn ($e) => str_contains($e->command, 'loyers:echeances'));

        $this->assertNotNull($event);
        $this->assertSame('0 6 1 * *', $event->expression);
    }

    public function test_ending_a_lease_frees_the_unit_and_drops_unpaid_future_dues(): void
    {
        $lease = $this->startLease();
        app(DueGenerator::class)->generateForMonth(CarbonImmutable::parse('2027-04-01'));
        $this->actingAs($this->owner);

        Livewire::test(Show::class, ['lease' => $lease])
            ->set('endDate', '2027-03-31')->call('endLease')->assertHasNoErrors();

        $this->assertSame(LeaseStatus::Ended, $lease->fresh()->status);
        $this->assertSame(UnitStatus::Free, $this->unit->fresh()->status);
        $this->assertSame(['2027-03'], Due::pluck('period')->all());
    }

    public function test_a_unit_cannot_have_two_active_leases(): void
    {
        $this->startLease();

        $this->expectException(\InvalidArgumentException::class);
        app(LeaseManager::class)->start($this->unit, $this->tenant('+2290197000009'), [
            'rent_amount' => 1, 'due_day' => 1, 'deposit_amount' => 0, 'advance_months' => 0, 'start_date' => '2027-03-01',
        ]);
    }

    public function test_owner_creates_a_lease_with_a_new_tenant_from_the_form(): void
    {
        $this->actingAs($this->owner);

        Livewire::withQueryParams(['logement' => $this->unit->id])->test(Create::class)
            ->assertSet('rentAmount', '30000')
            ->set('tenantName', 'Awa')->set('tenantPhone', '01 97 55 44 33')
            ->set('dueDay', '5')->set('depositAmount', '60000')->set('advanceMonths', '1')->set('startDate', '2027-03-01')
            ->call('save')->assertHasNoErrors()->assertRedirect();

        $tenant = Tenant::sole();
        $this->assertSame('+2290197554433', $tenant->phone);
        $this->assertTrue($tenant->whatsapp_opt_in);
        $this->assertNotNull($tenant->whatsapp_opt_in_at);
        $this->assertSame(DueStatus::Paid, Due::sole()->status);
    }

    public function test_lease_form_validation(): void
    {
        $this->actingAs($this->owner);

        Livewire::test(Create::class)
            ->set('unitId', $this->unit->id)->set('dueDay', '31')->set('rentAmount', '0')
            ->call('save')->assertHasErrors(['dueDay', 'rentAmount', 'tenantName', 'tenantPhone']);
    }

    public function test_owner_cannot_lease_another_owners_unit(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(Create::class)
            ->set('unitId', $this->unit->id)->set('tenantName', 'X')->set('tenantPhone', '0197000003')->set('rentAmount', '1000')
            ->call('save')->assertHasErrors('unitId');

        $this->assertSame(0, Lease::withoutGlobalScopes()->count());
    }

    public function test_tenant_crud_and_duplicate_phone(): void
    {
        $this->actingAs($this->owner);

        $c = Livewire::test(TenantsIndex::class)
            ->call('create')->set('name', 'Koffi')->set('phone', '01 97 00 00 01')->set('whatsapp_opt_in', true)
            ->call('save')->assertHasNoErrors();

        $tenant = Tenant::sole();
        $this->assertNotNull($tenant->whatsapp_opt_in_at);

        $c->call('create')->set('name', 'Autre')->set('phone', '0197000001')->call('save')->assertHasErrors('phone');

        $c->call('edit', $tenant->id)->set('whatsapp_opt_in', false)->call('save')->assertHasNoErrors();
        $this->assertNull($tenant->fresh()->whatsapp_opt_in_at);
    }

    public function test_pages_render(): void
    {
        $lease = $this->startLease(['advance_months' => 1]);
        app(DueGenerator::class)->generateForMonth(CarbonImmutable::parse('2027-04-01'));
        $this->actingAs($this->owner);

        $this->get('/locataires')->assertOk()->assertSee('Koffi');
        $this->get("/locataires/{$lease->tenant_id}")->assertOk()->assertSee('mars 2027');
        $this->get("/baux/{$lease->id}")->assertOk()->assertSee('Payé');
        $this->get('/baux/nouveau')->assertOk();
        $this->get("/biens/{$this->unit->property_id}")->assertOk()->assertSee('Koffi');
        $this->get('/tableau-de-bord')->assertOk()->assertSee('30 000 F');
    }

    public function test_other_owner_cannot_open_lease_or_tenant(): void
    {
        $lease = $this->startLease();
        $this->actingAs(User::factory()->create());

        $this->get("/baux/{$lease->id}")->assertNotFound();
        $this->get("/locataires/{$lease->tenant_id}")->assertNotFound();
    }
}
