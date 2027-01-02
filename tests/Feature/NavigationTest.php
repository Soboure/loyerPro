<?php

namespace Tests\Feature;

use App\Enums\PropertyType;
use App\Enums\UnitType;
use App\Enums\UserRole;
use App\Livewire\Collect;
use App\Livewire\Leases\Show as LeaseShow;
use App\Livewire\Tenants\Index as TenantsIndex;
use App\Models\Lease;
use App\Models\ManagerAccess;
use App\Models\Property;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Rent\LeaseManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Parcours pensés pour un débutant : menu, page « Encaisser », premiers pas, actions rangées dans « Options ». */
class NavigationTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Property $property;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setDate(2027, 3, 3));
        $this->owner = User::factory()->create();
        $this->property = Property::create(['owner_id' => $this->owner->id, 'name' => 'Maison', 'city' => 'Cotonou', 'type' => PropertyType::Maison]);
        $this->actingAs($this->owner);
    }

    private function lease(string $name, string $phone, int $advance): Lease
    {
        $unit = $this->property->units()->create(['label' => 'Chambre de '.$name, 'type' => UnitType::ChambreSalon, 'default_rent' => 30000]);
        $tenant = Tenant::create(['owner_id' => $this->owner->id, 'name' => $name, 'phone' => $phone]);

        return app(LeaseManager::class)->start($unit, $tenant, [
            'rent_amount' => 30000, 'due_day' => 5, 'deposit_amount' => 0, 'advance_months' => $advance, 'start_date' => '2027-02-01',
        ]);
    }

    public function test_collect_page_lists_debtors_first_and_opens_the_payment_form(): void
    {
        $this->lease('Ama', '+2290197000001', 2);
        $late = $this->lease('Koffi', '+2290197000002', 0);

        $this->get('/encaisser')->assertOk()
            ->assertSeeInOrder(['Koffi', '30 000 F', 'à payer', 'Ama', 'Tout est payé'])
            ->assertSee("baux/{$late->id}?encaisser=1", false);

        Livewire::test(Collect::class)->set('search', 'kof')->assertSee('Koffi')->assertDontSee('Ama');
    }

    public function test_collect_page_follows_the_manager_permission(): void
    {
        $this->lease('Koffi', '+2290197000002', 0);
        $manager = User::factory()->create(['role' => UserRole::Manager]);
        $access = ManagerAccess::create(['owner_id' => $this->owner->id, 'manager_id' => $manager->id, 'permissions' => ['payments.confirm']]);

        $this->actingAs($manager)->get('/encaisser')->assertForbidden();
        $this->get('/tableau-de-bord')->assertOk()->assertDontSee(route('collect'));

        $access->update(['permissions' => ['payments.cash']]);
        $this->get('/encaisser')->assertOk()->assertSee('Koffi');
        $this->get('/tableau-de-bord')->assertSee(route('collect'));
    }

    public function test_payment_form_suggests_what_is_due_today(): void
    {
        // Février en retard, mars pas encore échu : on propose février seulement, le montant affiché à l'écran.
        $late = $this->lease('Koffi', '+2290197000002', 0);
        Livewire::test(LeaseShow::class, ['lease' => $late])->call('startPayment')->assertSet('amount', '30000');

        // Rien de dû aujourd'hui : on propose le mois à venir.
        $ahead = $this->lease('Ama', '+2290197000001', 1);
        Livewire::test(LeaseShow::class, ['lease' => $ahead])->call('startPayment')->assertSet('amount', '30000');
    }

    public function test_first_steps_guide_until_the_first_tenant(): void
    {
        $this->get('/tableau-de-bord')->assertSee('Pour commencer')->assertSee(route('properties.show', $this->property));
        // Bien sans logement : le formulaire d'ajout est déjà ouvert.
        $this->get("/biens/{$this->property->id}")->assertSee('Nom du logement');

        $this->lease('Koffi', '+2290197000002', 0);
        $this->get('/tableau-de-bord')->assertDontSee('Pour commencer')->assertSee('Loyers de mars 2027');
    }

    public function test_edit_a_tenant_from_their_page_and_come_back(): void
    {
        $tenant = $this->lease('Koffi', '+2290197000002', 0)->tenant;
        $this->get("/locataires/{$tenant->id}")->assertSee("locataires?modifier={$tenant->id}", false);

        Livewire::withQueryParams(['modifier' => $tenant->id])->test(TenantsIndex::class)
            ->assertSet('name', 'Koffi')->set('name', 'Koffi A.')->call('save')
            ->assertRedirect(route('tenants.show', $tenant));
        $this->assertSame('Koffi A.', $tenant->fresh()->name);
    }
}
