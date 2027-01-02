<?php

namespace Tests\Feature;

use App\Enums\SubscriptionPlan;
use App\Enums\SubscriptionStatus;
use App\Exceptions\SasPayRefused;
use App\Livewire\Billing;
use App\Livewire\SubscriptionPay;
use App\Livewire\SubscriptionReturn;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Billing\Plans;
use App\Services\Billing\SubscriptionManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class SasPayTest extends TestCase
{
    use RefreshDatabase;

    private const SESSION = 'c9a17e2c-4b1a-4f0e-9c3d-2a1b3c4d5e6f';

    private const TRANSACTION = '9c3f2a10-4b7e-4f1a-9d2e-9b6a7c1e4a02';

    private const API = 'https://api.saspay.me/api/v1/checkout-sessions/';

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'payments.fake' => false,
            'payments.platform' => ['provider' => 'saspay', 'api_key' => 'sk_live_x', 'public_key' => null, 'webhook_secret' => 'whsec', 'sandbox' => false],
        ]);
        $this->owner = User::factory()->create(['phone' => '+2290197000001', 'email' => null]);
        Http::preventStrayRequests();
    }

    private function pending(): Subscription
    {
        return Subscription::withoutGlobalScopes()->create(['owner_id' => $this->owner->id, 'plan' => 'pro', 'units_count' => 1, 'amount' => 4000, 'provider_ref' => self::SESSION]);
    }

    /** Enveloppe documentée par SasPay dans l'introduction de sa référence API. */
    private function wrapped(array $data, int $code = 200)
    {
        return Http::response(['success' => true, 'data' => $data, 'code' => $code], $code);
    }

    private function fakeStatus(string $session, ?string $transaction): void
    {
        Http::fake([
            self::API.self::SESSION.'/status/' => $this->wrapped(['id' => self::SESSION, 'status' => $session, 'transaction_status' => $transaction]),
            self::API.'?*' => $this->wrapped(['results' => [
                ['id' => 'autre', 'transaction' => 'autre'],
                ['id' => self::SESSION, 'transaction' => self::TRANSACTION],
            ]]),
        ]);
    }

    private function webhook(array $payload, string $secret = 'whsec', ?int $time = null)
    {
        $time ??= time();
        $body = json_encode($payload);

        return $this->call('POST', '/webhooks/abonnements', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_WEBHOOK_TIMESTAMP' => (string) $time,
            'HTTP_X_WEBHOOK_SIGNATURE' => hash_hmac('sha256', "{$time}.{$body}", $secret),
        ], $body);
    }

    public function test_subscribing_opens_the_saspay_page(): void
    {
        Http::fake([self::API => $this->wrapped(['id' => self::SESSION, 'checkout_url' => 'https://pay.saspay.me/checkout/abc'], 201)]);

        Livewire::actingAs($this->owner)->test(SubscriptionPay::class, ['plan' => 'pro', 'cycle' => 'monthly'])->call('otherWay')->assertRedirect('https://pay.saspay.me/checkout/abc');

        $this->assertSame(self::SESSION, Subscription::sole()->provider_ref);
        Http::assertSent(fn ($r) => $r->hasHeader('Authorization', 'Bearer sk_live_x')
            && $r['amount'] === '4000.00' && $r['currency'] === 'XOF' && $r['country'] === 'BJ'
            && $r['customer_name'] === $this->owner->name
            && filter_var($r['customer_email'], FILTER_VALIDATE_EMAIL) !== null
            && $r['return_url'] === SubscriptionManager::returnUrl(Subscription::sole()));
    }

    public function test_saspay_outage_shows_a_message_instead_of_an_error_page(): void
    {
        Http::fake([self::API => Http::response([], 500)]);

        Livewire::actingAs($this->owner)->test(SubscriptionPay::class, ['plan' => 'pro', 'cycle' => 'monthly'])->call('otherWay')->assertHasErrors('pay')->assertNoRedirect();
    }

    public function test_webhook_activates_the_subscription_once(): void
    {
        $sub = $this->pending();
        $this->fakeStatus('PAID', 'SUCCESS');
        $payload = ['event' => 'transaction.success', 'data' => ['id' => self::TRANSACTION, 'status' => 'SUCCESS']];

        $this->webhook($payload)->assertOk()->assertJson(['settled' => true]);
        $this->webhook($payload)->assertOk()->assertJson(['settled' => false]);

        $this->assertSame(SubscriptionStatus::Active, $sub->fresh()->status);
        $this->assertSame(SubscriptionPlan::Pro, Plans::planFor($this->owner->id));
    }

    public function test_webhook_is_refused_or_ignored_when_it_should_be(): void
    {
        $sub = $this->pending();
        $this->fakeStatus('PENDING', 'PENDING');
        $payload = ['event' => 'transaction.success', 'data' => ['id' => self::TRANSACTION]];

        $this->webhook($payload, 'mauvais')->assertStatus(401);
        $this->webhook($payload, 'whsec', time() - 400)->assertStatus(401);
        Http::assertNothingSent();

        $this->webhook(['event' => 'webhook.test', 'data' => []])->assertOk()->assertJson(['ignored' => true]);
        $this->webhook($payload)->assertOk()->assertJson(['settled' => false]); // statut relu : pas encore payé
        $this->assertSame(SubscriptionStatus::Pending, $sub->fresh()->status);
    }

    public function test_return_page_confirms_by_itself_even_logged_out(): void
    {
        $sub = $this->pending();
        $this->fakeStatus('PAID', 'SUCCESS');
        $url = SubscriptionManager::returnUrl($sub);

        // La page s'ouvre sans attendre SasPay, même si SasPay ajoute des paramètres à l'adresse.
        $this->get($url.'?status=success')->assertOk()->assertSee('Nous vérifions votre paiement');
        Http::assertNothingSent();
        $this->get(substr($url, 0, -1).'x')->assertNotFound();

        Livewire::test(SubscriptionReturn::class, ['subscription' => $sub->id, 'token' => SubscriptionManager::returnToken($sub->id)])
            ->call('check')->assertSee('Paiement réussi')->assertSee('est actif')->assertDontSee('Nous vérifions');
        $this->assertSame(SubscriptionStatus::Active, $sub->fresh()->status);
    }

    public function test_return_page_says_not_to_pay_twice_when_confirmation_is_slow(): void
    {
        $sub = $this->pending();
        $this->fakeStatus('PENDING', 'PENDING');
        $page = Livewire::test(SubscriptionReturn::class, ['subscription' => $sub->id, 'token' => SubscriptionManager::returnToken($sub->id)]);

        for ($i = 0; $i < 30; $i++) {
            $page->call('check');
        }

        $page->assertSee('ne payez pas une deuxième fois')->call('checkAgain')->assertSee('Nous vérifions');
    }

    public function test_billing_page_notices_the_payment_when_saspay_page_was_closed(): void
    {
        $sub = $this->pending();
        $this->fakeStatus('PAID', 'SUCCESS');

        Livewire::actingAs($this->owner)->test(Billing::class)->assertSee('Vous avez déjà payé')
            ->call('checkPayment')->assertRedirect(SubscriptionManager::returnUrl($sub));
    }

    public function test_billing_page_notices_a_payment_already_activated_by_the_webhook(): void
    {
        $sub = $this->pending();
        $page = Livewire::actingAs($this->owner)->test(Billing::class);
        $sub->update(['status' => SubscriptionStatus::Active, 'expires_at' => now()->addMonth()]);

        $page->call('checkPayment')->assertRedirect(SubscriptionManager::returnUrl($sub));
    }

    public function test_hourly_check_keeps_failed_attempts_open_and_closes_expired_ones(): void
    {
        $sub = $this->pending();
        $this->fakeStatus('PENDING', 'FAILED');
        $this->artisan('abonnements:verifier')->assertSuccessful();
        $this->assertSame(SubscriptionStatus::Pending, $sub->fresh()->status);

        Http::swap(new Factory);
        $this->fakeStatus('EXPIRED', null);
        $this->artisan('abonnements:verifier')->assertSuccessful();
        $this->assertSame(SubscriptionStatus::Cancelled, $sub->fresh()->status);
    }

    public function test_saspay_can_check_the_address_before_we_have_the_secret(): void
    {
        $sub = $this->pending();
        $this->fakeStatus('PAID', 'SUCCESS');
        $payment = ['event' => 'transaction.success', 'data' => ['id' => self::TRANSACTION]];

        // Secret configuré : essais sans signature ou mal signés acceptés, vrai paiement mal signé refusé.
        $this->get('/webhooks/abonnements')->assertOk();
        $this->head('/webhooks/abonnements')->assertOk();
        $this->post('/webhooks/abonnements')->assertOk();
        $this->webhook(['event' => 'webhook.test', 'data' => []], 'autre')->assertOk();
        $this->webhook($payment, 'autre')->assertStatus(401);

        // Secret pas encore configuré : tout répond 200, mais rien n'est activé.
        config(['payments.platform.webhook_secret' => null]);
        $this->webhook($payment, '')->assertOk()->assertJson(['ignored' => true]);

        Http::assertNothingSent();
        $this->assertSame(SubscriptionStatus::Pending, $sub->fresh()->status);
    }

    public function test_unwrapped_responses_are_accepted_too(): void
    {
        Http::fake([self::API => Http::response(['id' => self::SESSION, 'checkout_url' => 'https://pay.saspay.me/checkout/abc'], 201)]);

        Livewire::actingAs($this->owner)->test(SubscriptionPay::class, ['plan' => 'pro', 'cycle' => 'monthly'])->call('otherWay')->assertRedirect('https://pay.saspay.me/checkout/abc');
    }

    public function test_refusal_reason_is_reported_without_the_key(): void
    {
        Exceptions::fake();
        Http::fake([self::API => Http::response(['success' => false, 'error' => ['message' => 'Clé refusée', 'code' => 'api_key_scope_forbidden'], 'code' => 403], 403)]);

        Livewire::actingAs($this->owner)->test(SubscriptionPay::class, ['plan' => 'pro', 'cycle' => 'monthly'])->call('otherWay')->assertHasErrors('pay');

        Exceptions::assertReported(fn (SasPayRefused $e) => str_contains($e->getMessage(), '403')
            && str_contains($e->getMessage(), 'api_key_scope_forbidden') && ! str_contains($e->getMessage(), 'sk_live_x'));
        $this->artisan('loyerpro:saspay')->expectsOutputToContain('Clé refusée')->assertFailed();
    }

    public function test_diagnostic_command_checks_the_connection(): void
    {
        Http::fake([
            self::API => $this->wrapped(['id' => self::SESSION, 'checkout_url' => 'https://pay.saspay.me/checkout/abc'], 201),
            self::API.self::SESSION.'/status/' => $this->wrapped(['id' => self::SESSION, 'status' => 'PENDING', 'transaction_status' => null]),
        ]);

        $this->artisan('loyerpro:saspay')->expectsOutputToContain('SasPay fonctionne')->assertSuccessful();
        $this->assertSame(0, Subscription::withoutGlobalScopes()->count());
    }

    private function payPage()
    {
        return Livewire::actingAs($this->owner)->test(SubscriptionPay::class, ['plan' => 'pro', 'cycle' => 'monthly']);
    }

    public function test_owner_pays_from_loyerpro_by_confirming_on_the_phone(): void
    {
        $api = 'https://api.saspay.me/api/v1/payments/';
        Http::fake([
            $api.'softpay/' => $this->wrapped(['id' => self::TRANSACTION, 'status' => 'PENDING', 'checkout_url' => '', 'instructions' => 'Composez *880#'], 201),
            $api.self::TRANSACTION.'/verify/' => Http::sequence()
                ->push(['success' => true, 'data' => ['status' => 'PENDING', 'requested_amount' => '4000.00']])
                ->push(['success' => true, 'data' => ['status' => 'SUCCESS', 'requested_amount' => '4000.00']]),
        ]);

        Livewire::actingAs($this->owner)->test(Billing::class)->call('subscribe', 'pro')->assertRedirect(route('billing.pay', ['pro', 'monthly']));
        $page = $this->payPage()->assertSee('4 000 F')->assertSet('phone', '0197000001')->set('network', 'moov_bj')->call('pay');

        $sub = Subscription::withoutGlobalScopes()->sole();
        $page->assertRedirect(SubscriptionManager::returnUrl($sub));
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/softpay/') && $r['amount'] === '4000.00' && $r['network'] === 'moov_bj'
            && $r['customer']['phone'] === '+2290197000001' && $r['customer']['last_name'] !== '' && $r->hasHeader('Idempotency-Key'));

        Livewire::test(SubscriptionReturn::class, ['subscription' => $sub->id, 'token' => SubscriptionManager::returnToken($sub->id)])
            ->call('check')->assertSee('Regardez votre téléphone')->assertSee('*880#')
            ->call('check')->assertSee('Paiement réussi');
        $this->assertSame(SubscriptionPlan::Pro, Plans::planFor($this->owner->id));
    }

    public function test_phone_payment_refused_or_too_low_activates_nothing(): void
    {
        $sub = $this->pending();
        $sub->update(['provider_ref' => 'pay_'.self::TRANSACTION]);
        $verify = 'https://api.saspay.me/api/v1/payments/'.self::TRANSACTION.'/verify/';
        Http::fake([$verify => Http::sequence()
            ->push(['success' => true, 'data' => ['status' => 'SUCCESS', 'requested_amount' => '200.00']])
            ->push(['success' => true, 'data' => ['status' => 'FAILED', 'requested_amount' => '4000.00']])]);

        $page = Livewire::test(SubscriptionReturn::class, ['subscription' => $sub->id, 'token' => SubscriptionManager::returnToken($sub->id)]);
        $page->call('check');
        $this->assertSame(SubscriptionStatus::Pending, $sub->fresh()->status);
        $page->call('check')->assertSee('Paiement non validé')->assertSee('Réessayer');
        $this->assertSame(SubscriptionStatus::Cancelled, $sub->fresh()->status);
    }

    public function test_webhook_settles_a_phone_payment(): void
    {
        $sub = $this->pending();
        $sub->update(['provider_ref' => 'pay_'.self::TRANSACTION]);
        Http::fake(['*/verify/' => $this->wrapped(['status' => 'SUCCESS', 'requested_amount' => '4000.00'])]);

        $this->webhook(['event' => 'transaction.success', 'data' => ['id' => self::TRANSACTION]])->assertOk()->assertJson(['settled' => true]);
        $this->assertSame(SubscriptionStatus::Active, $sub->fresh()->status);
    }

    public function test_pay_page_checks_network_number_and_slow_connection(): void
    {
        $keys = [];
        Http::fake(function ($request) use (&$keys) {
            $keys[] = $request->header('Idempotency-Key')[0];
            throw new ConnectionException('timeout');
        });

        $this->payPage()->call('pay')->assertHasErrors('network');
        $this->payPage()->set('network', 'mtn_bj')->set('phone', '+33612345678')->call('pay')->assertHasErrors('phone');
        $this->assertSame([], $keys);

        $this->payPage()->set('network', 'mtn_bj')->call('pay')->assertSee('refusez-la')->assertNoRedirect();
        $this->assertCount(2, $keys); // un second envoi, avec le même identifiant : pas de double débit
        $this->assertSame($keys[0], $keys[1]);
    }
}
