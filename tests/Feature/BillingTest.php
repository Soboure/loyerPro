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
        $this->assertSame(0, Plans::price(SubscriptionPlan::Decouverte));
        $this->assertSame(3000, Plans::price(SubscriptionPlan::Essentiel));
        $this->assertSame(5000, Plans::price(SubscriptionPlan::Pro));
        $this->assertSame(10000, Plans::price(SubscriptionPlan::Premium));
        $this->assertSame(50000, Plans::price(SubscriptionPlan::Pro, BillingCycle::Yearly));
    }

    public function test_each_plan_enforces_its_unit_limit_and_suggests_the_right_upgrade(): void
    {
        $add = fn () => Livewire::test(PropertyShow::class, ['property' => $this->property])
            ->call('newUnit')->set('label', 'Nouveau')->set('unitType', UnitType::ChambreSalon->value)->set('defaultRent', '30000')
            ->call('saveUnit');
        $this->actingAs($this->owner);

        $this->addUnits(10);
        $sub = $this->givePlan($this->owner, 'essentiel');
        $add()->assertHasErrors('label')->assertSee('Passez au plan Pro');

        $sub->update(['plan' => 'pro']);
        $add()->assertHasNoErrors();
        $this->property->units()->where('label', 'Nouveau')->update(['label' => 'Ancien']);
        for ($i = 12; $i <= 50; $i++) {
            $this->property->units()->create(['label' => "Studio $i", 'type' => UnitType::ChambreSalon, 'default_rent' => 30000]);
        }
        $add()->assertHasErrors('label')->assertSee('Passez au plan Premium');

        $sub->update(['plan' => 'premium']);
        $add()->assertHasNoErrors();
        $this->assertSame(51, $this->property->units()->count());
    }

    public function test_owner_cannot_buy_a_plan_too_small_for_their_units(): void
    {
        $this->addUnits(11);
        $this->actingAs($this->owner);

        Livewire::test(Billing::class)->assertSee('trop pour ce plan')
            ->call('subscribe', 'essentiel')->assertHasErrors('plan')->assertNoRedirect();
        $this->assertSame(0, Subscription::count());
    }

    public function test_paid_plans_have_the_features_shown_on_the_cards(): void
    {
        $sub = $this->givePlan($this->owner, 'essentiel');
        $this->assertTrue(Plans::ownerHas($this->owner->id, 'reminders'));
        foreach (['monthly_summary', 'exports', 'online_payments', 'managers'] as $feature) {
            $sub->update(['plan' => 'essentiel']);
            $this->assertFalse(Plans::ownerHas($this->owner->id, $feature));
            $sub->update(['plan' => 'pro']);
            $this->assertTrue(Plans::ownerHas($this->owner->id, $feature));
            $sub->update(['plan' => 'premium']);
            $this->assertTrue(Plans::ownerHas($this->owner->id, $feature));
        }
    }

    public function test_pro_allows_one_manager_and_premium_has_no_limit(): void
    {
        $sub = $this->givePlan($this->owner, 'pro');
        $this->actingAs($this->owner);
        $add = fn (string $phone) => Livewire::test(Managers::class)->set('name', 'Paul')->set('phone', $phone)->call('add');

        $add('0166112233')->assertHasNoErrors();
        $add('0166112233')->assertHasNoErrors(); // même personne : simple mise à jour
        $add('0166112244')->assertHasErrors('phone')->assertSee('plan Premium');
        $this->assertDatabaseMissing('users', ['phone' => '+2290166112244']);

        $sub->update(['plan' => 'premium']);
        $add('0166112244')->assertHasNoErrors();
        $this->assertDatabaseCount('manager_access', 2);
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
        $this->get('/exports')->assertOk()->assertSee('Inclus dans le plan Pro');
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

        $this->post(route('fake-gateway.complete', $subscription->provider_ref), ['approve' => 1])->assertRedirect(SubscriptionManager::returnUrl($subscription));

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

        $this->assertNotNull(app(SubscriptionManager::class)->settle($sub->provider_ref, new GatewayStatus(GatewayStatus::APPROVED, 3000)));
        $this->assertNull(app(SubscriptionManager::class)->settle($sub->provider_ref, new GatewayStatus(GatewayStatus::APPROVED, 3000)));
        $this->assertSame(1, Subscription::where('status', 'active')->count());
    }

    public function test_platform_webhook_requires_signature_and_rereads_status(): void
    {
        config(['payments.platform.webhook_secret' => 'whsec']);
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
