<?php

namespace Tests\Feature;

use App\Enums\PropertyType;
use App\Enums\UnitType;
use App\Livewire\Properties\Index;
use App\Livewire\Properties\Show;
use App\Models\AuditLog;
use App\Models\ManagerAccess;
use App\Models\Property;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PropertiesTest extends TestCase
{
    use RefreshDatabase;

    private function makeProperty(User $owner, string $name = 'Maison Akpakpa'): Property
    {
        return Property::create(['owner_id' => $owner->id, 'name' => $name, 'city' => 'Cotonou', 'type' => PropertyType::Maison]);
    }

    public function test_owner_creates_a_property(): void
    {
        $owner = User::factory()->create();
        $this->actingAs($owner);

        Livewire::test(Index::class)
            ->set('name', 'Maison Akpakpa')->set('city', 'Cotonou')->set('district', 'Akpakpa')->set('type', 'maison')
            ->call('save')->assertHasNoErrors();

        $property = Property::sole();
        $this->assertSame($owner->id, $property->owner_id);
        $this->assertSame(PropertyType::Maison, $property->type);
    }

    public function test_property_validation(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(Index::class)->set('type', 'chateau')->call('save')
            ->assertHasErrors(['name' => 'required', 'city' => 'required', 'type']);
    }

    public function test_pages_render(): void
    {
        $owner = User::factory()->create();
        $property = $this->makeProperty($owner);
        $property->units()->create(['label' => 'Chambre 1', 'type' => UnitType::EntrerCoucher, 'default_rent' => 15000]);

        $this->actingAs($owner);
        $this->get('/tableau-de-bord')->assertOk()->assertSee('Pour commencer')->assertSee('Installer un locataire');
        $this->get('/biens')->assertOk()->assertSee('Maison Akpakpa');
        $this->get("/biens/{$property->id}")->assertOk()->assertSee('Chambre 1')->assertSee('15 000 F');
    }

    public function test_owner_cannot_open_another_owners_property(): void
    {
        $property = $this->makeProperty(User::factory()->create());

        $this->actingAs(User::factory()->create())->get("/biens/{$property->id}")->assertNotFound();
    }

    public function test_owner_manages_units(): void
    {
        $owner = User::factory()->create();
        $property = $this->makeProperty($owner);
        $this->actingAs($owner);

        $component = Livewire::test(Show::class, ['property' => $property])
            ->call('newUnit')
            ->set('label', 'Chambre 1')->set('unitType', 'chambre_salon')->set('defaultRent', '35000')
            ->call('saveUnit')->assertHasNoErrors();

        $unit = Unit::sole();
        $this->assertSame($owner->id, $unit->owner_id);
        $this->assertSame(35000, $unit->default_rent);

        // Nom en double dans le même bien
        $component->call('newUnit')
            ->set('label', 'Chambre 1')->set('unitType', 'boutique')->set('defaultRent', '1000')
            ->call('saveUnit')->assertHasErrors('label');

        // Modification
        $component->call('editUnit', $unit->id)->set('defaultRent', '40000')
            ->call('saveUnit')->assertHasNoErrors();
        $this->assertSame(40000, $unit->fresh()->default_rent);

        // Suppression journalisée
        $component->call('deleteUnit', $unit->id);
        $this->assertSame(0, Unit::count());
        $this->assertSame('unit.deleted', AuditLog::sole()->action);
    }

    public function test_unit_with_lease_cannot_be_deleted(): void
    {
        $owner = User::factory()->create();
        $property = $this->makeProperty($owner);
        $unit = $property->units()->create(['label' => 'Chambre 1', 'type' => UnitType::EntrerCoucher, 'default_rent' => 15000]);
        $tenant = Tenant::create(['owner_id' => $owner->id, 'name' => 'Koffi', 'phone' => '+2290197000001']);
        $unit->leases()->create(['tenant_id' => $tenant->id, 'rent_amount' => 15000, 'due_day' => 5, 'start_date' => now()]);
        $this->actingAs($owner);

        Livewire::test(Show::class, ['property' => $property])
            ->call('deleteUnit', $unit->id)->assertHasErrors('units')
            ->call('deleteProperty')->assertHasErrors('property');

        $this->assertSame(1, Unit::count());
        $this->assertSame(1, Property::count());
    }

    public function test_owner_edits_and_deletes_property(): void
    {
        $owner = User::factory()->create();
        $property = $this->makeProperty($owner);
        $this->actingAs($owner);

        Livewire::test(Show::class, ['property' => $property])
            ->call('editProperty')->set('name', 'Immeuble Calavi')->set('type', 'immeuble')
            ->call('updateProperty')->assertHasNoErrors()
            ->call('deleteProperty')->assertRedirect(route('properties.index'));

        $this->assertSame(0, Property::count());
        $this->assertSame('property.deleted', AuditLog::sole()->action);
    }

    public function test_manager_can_view_but_not_modify(): void
    {
        $owner = User::factory()->create();
        $manager = User::factory()->manager()->create();
        $property = $this->makeProperty($owner);
        $unit = $property->units()->create(['label' => 'Chambre 1', 'type' => UnitType::EntrerCoucher, 'default_rent' => 15000]);
        ManagerAccess::create(['owner_id' => $owner->id, 'manager_id' => $manager->id, 'permissions' => []]);

        $this->actingAs($manager);
        $this->get("/biens/{$property->id}")->assertOk()->assertDontSee('Ajouter un logement');

        Livewire::test(Show::class, ['property' => $property])->call('deleteUnit', $unit->id)->assertForbidden();
        Livewire::test(Index::class)->set('name', 'X')->set('city', 'Y')->set('type', 'maison')->call('save')->assertForbidden();
        $this->assertSame(1, Unit::count());
    }
}
