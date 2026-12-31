<?php

namespace Tests\Feature;

use App\Enums\DueStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentProvider;
use App\Enums\PropertyType;
use App\Enums\UnitType;
use App\Models\Due;
use App\Models\Lease;
use App\Models\ManagerAccess;
use App\Models\PaymentAccount;
use App\Models\Property;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DataModelTest extends TestCase
{
    use RefreshDatabase;

    /** Crée un bien, une unité, un locataire, un bail et une échéance pour $owner. */
    private function seedOwner(User $owner): Due
    {
        $property = Property::create([
            'owner_id' => $owner->id, 'name' => 'Maison', 'city' => 'Cotonou', 'type' => PropertyType::Maison,
        ]);
        $unit = $property->units()->create(['label' => 'Chambre 1', 'type' => UnitType::EntrerCoucher, 'default_rent' => 20000]);
        $tenant = Tenant::create(['owner_id' => $owner->id, 'name' => 'Locataire', 'phone' => '+22997000001']);
        $lease = $unit->leases()->create([
            'tenant_id' => $tenant->id, 'rent_amount' => 20000, 'due_day' => 5, 'start_date' => '2027-01-01',
        ]);

        return $lease->dues()->create(['period' => '2027-01', 'amount' => 20000, 'due_date' => '2027-01-05']);
    }

    public function test_owner_id_is_inherited_from_parents(): void
    {
        $owner = User::factory()->create();
        $due = $this->seedOwner($owner);

        $payment = $due->payments()->create(['amount' => 5000, 'method' => PaymentMethod::Cash]);

        $this->assertSame($owner->id, Unit::first()->owner_id);
        $this->assertSame($owner->id, Lease::first()->owner_id);
        $this->assertSame($owner->id, $due->owner_id);
        $this->assertSame($owner->id, $payment->owner_id);
        $this->assertSame(DueStatus::Upcoming, $due->fresh()->status);
    }

    public function test_an_owner_never_sees_another_owners_data(): void
    {
        $alice = User::factory()->create();
        $bob = User::factory()->create();
        $this->seedOwner($alice);
        $this->seedOwner($bob);

        $this->actingAs($alice);

        $this->assertSame(1, Property::count());
        $this->assertSame(1, Due::count());
        $this->assertTrue(Due::all()->every(fn ($d) => $d->owner_id === $alice->id));
        $this->assertNull(Property::where('owner_id', $bob->id)->first());
    }

    public function test_a_manager_sees_only_owners_who_granted_access(): void
    {
        $alice = User::factory()->create();
        $bob = User::factory()->create();
        $manager = User::factory()->manager()->create();
        $this->seedOwner($alice);
        $this->seedOwner($bob);
        ManagerAccess::create(['owner_id' => $alice->id, 'manager_id' => $manager->id, 'permissions' => ['payments.cash']]);

        $this->actingAs($manager);

        $this->assertSame([$alice->id], Due::pluck('owner_id')->all());
        $this->assertTrue(ManagerAccess::first()->allows('payments.cash'));
    }

    public function test_admin_sees_everything(): void
    {
        $this->seedOwner(User::factory()->create());
        $this->seedOwner(User::factory()->create());

        $this->actingAs(User::factory()->admin()->create());

        $this->assertSame(2, Due::count());
    }

    public function test_provider_ref_is_unique_so_webhooks_are_idempotent(): void
    {
        $due = $this->seedOwner(User::factory()->create());
        $attrs = ['amount' => 20000, 'method' => PaymentMethod::MomoLink, 'provider' => PaymentProvider::Fedapay, 'provider_ref' => 'trx_123'];
        $due->payments()->create($attrs);

        // Plusieurs paiements en espèces sans provider_ref restent possibles.
        $due->payments()->create(['amount' => 1000, 'method' => PaymentMethod::Cash]);
        $due->payments()->create(['amount' => 1000, 'method' => PaymentMethod::Cash]);

        // Un autre propriétaire peut avoir le même numéro de transaction sur son propre compte.
        $this->seedOwner(User::factory()->create())->payments()->create($attrs);

        $this->expectException(QueryException::class);
        $due->payments()->create($attrs);
    }

    public function test_only_one_due_per_lease_and_month(): void
    {
        $due = $this->seedOwner(User::factory()->create());

        $this->expectException(QueryException::class);
        $due->lease->dues()->create(['period' => '2027-01', 'amount' => 20000, 'due_date' => '2027-01-05']);
    }

    public function test_user_phone_is_unique(): void
    {
        User::factory()->create(['phone' => '+22990000001']);

        $this->expectException(QueryException::class);
        User::factory()->create(['phone' => '+22990000001']);
    }

    public function test_provider_api_key_is_encrypted_at_rest(): void
    {
        $owner = User::factory()->create();
        $account = PaymentAccount::create([
            'owner_id' => $owner->id, 'provider' => PaymentProvider::Fedapay, 'api_key' => 'sk_live_secret',
        ]);

        $raw = DB::table('payment_accounts')->where('id', $account->id)->value('api_key');

        $this->assertNotSame('sk_live_secret', $raw);
        $this->assertSame('sk_live_secret', $account->fresh()->api_key);
    }
}
