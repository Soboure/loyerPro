<?php

namespace Tests\Feature;

use App\Enums\BillingCycle;
use App\Enums\PropertyType;
use App\Enums\SubscriptionPlan;
use App\Enums\SubscriptionStatus;
use App\Enums\UnitType;
use App\Livewire\Billing;
use App\Livewire\Properties\Show as PropertyShow;
use App\Livewire\Settings\Managers;
use App\Models\Property;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Billing\Plans;
use App\Services\Billing\SubscriptionManager;
use App\Services\Payments\FakeGateway;
use App\Services\Payments\GatewayStatus;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;
use Tests\TestCase;

class BillingTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Property $property;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2027-03-10 10:00'));
        $this->owner = User::factory()->create();
        $this->property = Property::create(['owner_id' => $this->owner->id, 'name' => 'Maison', 'city' => 'Cotonou', 'type' => PropertyType::Maison]);
    }

    private function addUnits(int $n): void
    {
        for ($i = 1; $i <= $n; $i++) {
            $this->property->units()->create(['label' => "Chambre $i", 'type' => UnitType::ChambreSalon, 'default_rent' => 30000]);
        }
    }

    public function test_pricing_follows_the_spec(): void
    {
        $this->assertSame(0, Plans::price(SubscriptionPlan::Decouverte, 10));
        $this->assertSame(2500, Plans::price(SubscriptionPlan::Essentiel, 2));
        $this->assertSame(6000, Plans::price(SubscriptionPlan::Essentiel, 12));
        $this->assertSame(5000, Plans::price(SubscriptionPlan::Pro, 4));
        $this->assertSame(8000, Plans::price(SubscriptionPlan::Pro, 10));
        $this->assertSame(80000, Plans::price(SubscriptionPlan::Pro, 10, BillingCycle::Yearly));
    }

    public function test_free_plan_is_limited_to_two_units(): void
    {
        $this->assertSame(2, Plans::FREE_UNITS);
        $this->addUnits(2);
        $this->actingAs($this->owner);

        Livewire::test(PropertyShow::class, ['property' => $this->property])
            ->call('newUnit')->set('label', 'Chambre 3')->set('unitType', UnitType::ChambreSalon->value)->set('defaultRent', '30000')
            ->call('saveUnit')->assertHasErrors('label');
        $this->assertSame(2, $this->property->units()->count());

        $this->givePlan($this->owner, 'essentiel');
        Livewire::test(PropertyShow::class, ['property' => $this->property])
            ->call('newUnit')->set('label', 'Chambre 3')->set('unitType', UnitType::ChambreSalon->value)->set('defaultRent', '30000')
            ->call('saveUnit')->assertHasNoErrors();
        $this->assertSame(3, $this->property->units()->count());
    }

    public function test_free_account_created_with_three_units_keeps_them_but_cannot_add_more(): void
    {
        $this->addUnits(3); // ancienne limite du plan gratuit
        $this->actingAs($this->owner);

        Livewire::test(PropertyShow::class, ['property' => $this->property])
            ->call('newUnit')->set('label', 'Chambre 4')->set('unitType', UnitType::ChambreSalon->value)->set('defaultRent', '30000')
            ->call('saveUnit')->assertHasErrors('label');
        $this->assertSame(3, $this->property->units()->count());

        // Les logements existants restent modifiables.
        $unit = $this->property->units()->first();
        Livewire::test(PropertyShow::class, ['property' => $this->property])
            ->call('editUnit', $unit->id)->set('defaultRent', '35000')->call('saveUnit')->assertHasNoErrors();
        $this->assertSame(35000, $unit->fresh()->default_rent);

        Livewire::test(Billing::class)->assertSee('Vos 3 logements sont conservés');
    }

    public function test_landing_and_billing_show_the_two_units_limit(): void
    {
        $this->get('/')->assertOk()->assertSee("jusqu'à 2 logements", false);
        $this->actingAs($this->owner);
        Livewire::test(Billing::class)->assertSee('2 logements maximum');
    }

    public function test_free_plan_locks_paid_features(): void
    {
        $this->actingAs($this->owner);
        $this->get('/exports')->assertOk()->assertSee('Inclus dans le plan Essentiel');
        $this->get('/exports/encaissements/excel')->assertForbidden();
        Livewire::test(Managers::class)->set('name', 'Paul')->set('phone', '0166112233')->call('add')->assertHasErrors('phone');
        $this->assertFalse(Plans::ownerHas($this->owner->id, 'reminders'));
    }

    public function test_owner_subscribes_with_mobile_money_through_the_gateway(): void
    {
        $this->addUnits(6);
        $this->actingAs($this->owner);

        $component = Livewire::test(Billing::class)->assertSee('Découverte')->assertSee('5 000 F')
            ->call('subscribe', 'pro');
        $subscription = Subscription::firstOrFail();
        $this->assertSame(SubscriptionStatus::Pending, $subscription->status);
        $this->assertSame(5000, $subscription->amount);
        $component->assertRedirect(route('fake-gateway.show', $subscription->provider_ref));

        $this->post(route('fake-gateway.complete', $subscription->provider_ref), ['approve' => 1])->assertRedirect(route('billing'));

        $subscription->refresh();
        $this->assertSame(SubscriptionStatus::Active, $subscription->status);
        $this->assertTrue($subscription->expires_at->equalTo(now()->addMonth()));
        $this->assertSame(SubscriptionPlan::Pro, Plans::planFor($this->owner->id));
        $this->assertTrue(Plans::ownerHas($this->owner->id, 'managers'));
        $this->get('/abonnement')->assertSee('Valable jusqu');

        // Renouvellement du même plan : prolongé à partir de la fin actuelle.
        [$renewal] = app(SubscriptionManager::class)->checkout($this->owner, SubscriptionPlan::Pro, BillingCycle::Yearly);
        $this->assertSame(50000, $renewal->amount);
        app(SubscriptionManager::class)->settle($renewal->provider_ref, new GatewayStatus(GatewayStatus::APPROVED, 50000));
        $this->assertTrue($renewal->fresh()->expires_at->equalTo(now()->addMonth()->addYear()));
    }

    public function test_settlement_is_idempotent_and_checks_amount(): void
    {
        $this->actingAs($this->owner);
        [$sub] = app(SubscriptionManager::class)->checkout($this->owner, SubscriptionPlan::Essentiel, BillingCycle::Monthly);

        $this->assertNull(app(SubscriptionManager::class)->settle($sub->provider_ref, new GatewayStatus(GatewayStatus::APPROVED, 1000)));
        $this->assertSame(SubscriptionStatus::Pending, $sub->fresh()->status);

        $this->assertNotNull(app(SubscriptionManager::class)->settle($sub->provider_ref, new GatewayStatus(GatewayStatus::APPROVED, 2500)));
        $this->assertNull(app(SubscriptionManager::class)->settle($sub->provider_ref, new GatewayStatus(GatewayStatus::APPROVED, 2500)));
        $this->assertSame(1, Subscription::where('status', 'active')->count());
    }

    public function test_platform_webhook_requires_signature_and_rereads_status(): void
    {
        $this->actingAs($this->owner);
        [$sub] = app(SubscriptionManager::class)->checkout($this->owner, SubscriptionPlan::Essentiel, BillingCycle::Monthly);
        auth()->logout();

        $this->postJson('/webhooks/abonnements', ['reference' => $sub->provider_ref], ['X-Fake-Signature' => 'bad'])->assertStatus(401);

        // Signature valide mais paiement encore « en attente » chez la passerelle : rien n'est activé.
        $sig = FakeGateway::signature($sub->provider_ref);
        $this->postJson('/webhooks/abonnements', ['reference' => $sub->provider_ref], ['X-Fake-Signature' => $sig])->assertOk()->assertJson(['settled' => false]);

        $t = Cache::get("fake-gateway:{$sub->provider_ref}");
        Cache::put("fake-gateway:{$sub->provider_ref}", ['status' => GatewayStatus::APPROVED] + $t);
        $this->postJson('/webhooks/abonnements', ['reference' => $sub->provider_ref], ['X-Fake-Signature' => $sig])->assertOk()->assertJson(['settled' => true]);
    }

    public function test_expired_subscription_falls_back_to_free_plan(): void
    {
        $sub = $this->givePlan($this->owner, 'essentiel');
        $sub->update(['expires_at' => now()->addDay()]);
        $this->travel(2)->days();

        $this->assertSame(SubscriptionPlan::Decouverte, Plans::planFor($this->owner->id));
        $this->artisan('abonnements:expirer')->assertSuccessful();
        $this->assertSame(SubscriptionStatus::Expired, $sub->fresh()->status);
    }
}
