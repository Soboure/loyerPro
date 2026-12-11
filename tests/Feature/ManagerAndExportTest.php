<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\PropertyType;
use App\Enums\UnitType;
use App\Enums\UserRole;
use App\Livewire\Leases\Show as LeaseShow;
use App\Livewire\Settings\Managers;
use App\Models\Lease;
use App\Models\ManagerAccess;
use App\Models\Payment;
use App\Models\Property;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Exports\CollectionsExport;
use App\Services\Rent\LeaseManager;
use App\Services\Rent\PaymentRecorder;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use OpenSpout\Reader\XLSX\Reader;
use Tests\TestCase;

class ManagerAndExportTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Lease $lease;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->travelTo(CarbonImmutable::parse('2027-03-10 10:00'));

        $this->owner = User::factory()->create(['name' => 'Mme Adjovi']);
        $this->givePlan($this->owner);
        $property = Property::create(['owner_id' => $this->owner->id, 'name' => 'Maison', 'city' => 'Cotonou', 'type' => PropertyType::Maison]);
        $unit = $property->units()->create(['label' => 'Chambre 1', 'type' => UnitType::ChambreSalon, 'default_rent' => 30000]);
        $tenant = Tenant::create(['owner_id' => $this->owner->id, 'name' => 'Koffi', 'phone' => '+2290197000001']);
        $this->lease = app(LeaseManager::class)->start($unit, $tenant, [
            'rent_amount' => 30000, 'due_day' => 5, 'deposit_amount' => 0, 'advance_months' => 0, 'start_date' => '2027-02-01',
        ]);
    }

    private function addManager(array $permissions = ['payments.cash']): User
    {
        $this->actingAs($this->owner);
        Livewire::test(Managers::class)
            ->set('name', 'Paul')->set('phone', '01 66 11 22 33')->set('permissions', $permissions)
            ->call('add')->assertHasNoErrors()->assertSee('Paul');

        return User::firstWhere('phone', '+2290166112233');
    }

    public function test_owner_invites_a_manager_who_sees_only_that_owner(): void
    {
        $manager = $this->addManager();
        $this->assertSame(UserRole::Manager, $manager->role);
        $this->assertDatabaseHas('audit_logs', ['action' => 'manager.granted']);

        $other = User::factory()->create();
        Tenant::create(['owner_id' => $other->id, 'name' => 'Inconnu', 'phone' => '+2290197999999']);

        $this->actingAs($manager);
        $this->get('/locataires')->assertOk()->assertSee('Koffi')->assertDontSee('Inconnu');
        $this->get('/parametres/gestionnaires')->assertForbidden();
        $this->get('/parametres/encaissement')->assertForbidden();
    }

    public function test_manager_permissions_control_cash_and_confirmation(): void
    {
        $manager = $this->addManager(['payments.cash']);
        $this->actingAs($manager);

        Livewire::test(LeaseShow::class, ['lease' => $this->lease])
            ->set('amount', '30000')->set('method', 'cash')->set('paidAt', '2027-03-10')->call('recordPayment')->assertHasNoErrors();
        $this->assertSame(30000, (int) Payment::where('status', PaymentStatus::Confirmed)->sum('amount'));

        $pending = app(PaymentRecorder::class)->declareMomoDirect($this->lease->dues()->where('period', '2027-03')->first(), 30000, 'REF1');
        Livewire::test(LeaseShow::class, ['lease' => $this->lease])->call('confirmPayment', $pending->id)->assertForbidden();

        $access = ManagerAccess::withoutGlobalScopes()->first();
        $this->actingAs($this->owner);
        Livewire::test(Managers::class)->call('togglePermission', $access->id, 'payments.confirm');
        $this->assertTrue($access->fresh()->allows('payments.confirm'));

        $this->actingAs($manager);
        Livewire::test(LeaseShow::class, ['lease' => $this->lease])->call('confirmPayment', $pending->id)->assertHasNoErrors();
        $this->assertSame(PaymentStatus::Confirmed, $pending->fresh()->status);
    }

    public function test_revoked_manager_loses_access(): void
    {
        $manager = $this->addManager();
        Livewire::test(Managers::class)->call('revoke', ManagerAccess::first()->id);

        $this->actingAs($manager);
        $this->get("/baux/{$this->lease->id}")->assertNotFound();
    }

    public function test_owner_phone_cannot_become_manager(): void
    {
        $this->actingAs($this->owner);
        $other = User::factory()->create(['phone' => '+2290166112233']);
        Livewire::test(Managers::class)->set('name', 'X')->set('phone', '0166112233')->call('add')->assertHasErrors('phone');
        $this->assertSame(UserRole::Owner, $other->fresh()->role);
    }

    public function test_exports_excel_and_pdf_for_the_month(): void
    {
        $this->actingAs($this->owner);
        app(PaymentRecorder::class)->record($this->lease, 45000, PaymentMethod::Cash, now());

        $rows = app(CollectionsExport::class)->rows(CarbonImmutable::parse('2027-03-01'));
        $this->assertCount(2, $rows);
        $this->assertSame(45000, $rows->sum(7));

        $this->get('/exports')->assertOk()->assertSee('45 000 F');

        $response = $this->get('/exports/encaissements/excel?mois=2027-03')->assertOk();
        $file = $response->baseResponse->getFile()->getPathname();
        $reader = new Reader;
        $reader->open($file);
        $values = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $values[] = $row->toArray();
            }
        }
        $reader->close();
        $this->assertSame('Locataire', $values[0][1]);
        $this->assertSame('Koffi', $values[1][1]);
        $this->assertEquals(45000, end($values)[7]);

        $pdf = $this->get('/exports/encaissements/pdf?mois=2027-03')->assertOk();
        $this->assertStringStartsWith('%PDF', $pdf->getContent());

        $this->get('/exports/encaissements/excel?mois=2027-02')->assertOk();
        $this->get('/exports/encaissements/csv')->assertNotFound();
    }
}
