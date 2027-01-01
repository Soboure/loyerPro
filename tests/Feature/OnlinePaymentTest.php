<?php

namespace Tests\Feature;

use App\Enums\DueStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\PropertyType;
use App\Enums\UnitType;
use App\Http\Controllers\ReceiptController;
use App\Livewire\Pay\LeasePayment;
use App\Livewire\Settings\PaymentAccounts;
use App\Models\AuditLog;
use App\Models\Lease;
use App\Models\Payment;
use App\Models\PaymentAccount;
use App\Models\Property;
use App\Models\Receipt;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Payments\FakeGateway;
use App\Services\Payments\FedaPayGateway;
use App\Services\Payments\GatewayCredentials;
use App\Services\Payments\GatewayStatus;
use App\Services\Rent\LeaseManager;
use App\Services\Rent\PaymentRecorder;
use App\Support\PayLink;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class OnlinePaymentTest extends TestCase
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

    private function onlineAccount(): PaymentAccount
    {
        return PaymentAccount::create(['owner_id' => $this->owner->id, 'provider' => 'fedapay', 'api_key' => 'sk', 'webhook_secret' => 'whsec', 'sandbox' => true]);
    }

    public function test_pay_page_requires_a_valid_signature(): void
    {
        $this->get("/payer/{$this->lease->id}")->assertForbidden();
        $this->get(PayLink::for($this->lease))->assertOk()->assertSee('30 000 F')->assertSee('Mme Adjovi')->assertSee("J'envoie au numéro du propriétaire", false);
    }

    public function test_tenant_declares_a_momo_direct_payment_then_owner_confirms(): void
    {
        Livewire::test(LeasePayment::class, ['lease' => $this->lease->id])
            ->assertSet('amount', '30000')
            ->set('mode', 'direct')->set('reference', 'MP123')
            ->call('declareSent')->assertHasNoErrors()->assertSet('mode', 'sent')->assertSee('Paiement envoyé');

        $payment = Payment::sole();
        $this->assertSame(PaymentStatus::Pending, $payment->status);
        $this->assertSame('2027-02', $payment->due->period); // le plus ancien d'abord
        $this->assertSame(0, Receipt::count());

        $this->actingAs($this->owner);
        app(PaymentRecorder::class)->confirm($payment);
        $this->assertSame(DueStatus::Paid, $payment->due->fresh()->status);
        $this->assertSame(1, Receipt::count());
    }

    public function test_online_payment_with_the_simulated_gateway(): void
    {
        $this->onlineAccount();

        $c = Livewire::test(LeasePayment::class, ['lease' => $this->lease->id])
            ->assertSee('Payer avec Mobile Money')
            ->call('payOnline');

        $payment = Payment::sole();
        $this->assertSame(PaymentMethod::MomoLink, $payment->method);
        $this->assertSame(PaymentStatus::Pending, $payment->status);
        $c->assertRedirect(route('fake-gateway.show', $payment->provider_ref));

        $this->get(route('fake-gateway.show', $payment->provider_ref))->assertOk()->assertSee('30 000 F');
        $this->post(route('fake-gateway.complete', $payment->provider_ref), ['approve' => 1])->assertRedirect();

        $this->assertSame(PaymentStatus::Confirmed, $payment->fresh()->status);
        $this->assertSame(DueStatus::Paid, $payment->due->fresh()->status);
        $this->assertSame(1, Receipt::count());
        Storage::disk('local')->assertExists(Receipt::sole()->fresh()->pdf_path); // PDF généré par l'écouteur (file sync en test)
    }

    public function test_declined_online_payment_is_marked_failed(): void
    {
        $this->onlineAccount();
        Livewire::test(LeasePayment::class, ['lease' => $this->lease->id])->call('payOnline');
        $payment = Payment::sole();

        $this->post(route('fake-gateway.complete', $payment->provider_ref), ['approve' => 0]);

        $this->assertSame(PaymentStatus::Failed, $payment->fresh()->status);
        $this->assertSame(0, $payment->due->fresh()->amount_paid);
    }

    public function test_webhook_rejects_bad_signature_and_is_idempotent(): void
    {
        $account = $this->onlineAccount();
        Livewire::test(LeasePayment::class, ['lease' => $this->lease->id])->call('payOnline');
        $payment = Payment::sole();
        $ref = $payment->provider_ref;
        $url = route('webhooks.payments', ['provider' => 'fedapay', 'account' => $account->id]);

        $this->postJson($url, ['reference' => $ref], ['X-Fake-Signature' => 'faux'])->assertStatus(401);

        // Le « fournisseur » dit approuvé ; le webhook arrive deux fois.
        $t = cache()->get("fake-gateway:{$ref}");
        $t['status'] = 'approved';
        cache()->put("fake-gateway:{$ref}", $t);
        $headers = ['X-Fake-Signature' => FakeGateway::signature($ref)];
        $this->postJson($url, ['reference' => $ref], $headers)->assertOk()->assertJson(['settled' => true]);
        $this->postJson($url, ['reference' => $ref], $headers)->assertOk()->assertJson(['settled' => false]);

        $this->assertSame(30000, $payment->due->fresh()->amount_paid);
        $this->assertSame(1, Receipt::count());
    }

    public function test_webhook_does_not_trust_the_body_without_provider_approval(): void
    {
        $account = $this->onlineAccount();
        Livewire::test(LeasePayment::class, ['lease' => $this->lease->id])->call('payOnline');
        $ref = Payment::sole()->provider_ref;

        // Signature valide mais la passerelle dit toujours « pending » : rien n'est encaissé.
        $this->postJson(route('webhooks.payments', ['provider' => 'fedapay', 'account' => $account->id]), ['reference' => $ref, 'status' => 'approved'], ['X-Fake-Signature' => FakeGateway::signature($ref)])
            ->assertOk()->assertJson(['settled' => false]);

        $this->assertSame(PaymentStatus::Pending, Payment::sole()->status);
    }

    public function test_receipt_pdf_for_owner_and_signed_link_for_tenant(): void
    {
        $this->actingAs($this->owner);
        app(PaymentRecorder::class)->record($this->lease, 30000, PaymentMethod::Cash, now());
        $receipt = Receipt::sole();

        $this->get(route('receipts.show', $receipt))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->get("/q/{$receipt->id}")->assertForbidden();
        $this->get(ReceiptController::publicUrl($receipt))->assertOk()->assertHeader('Content-Type', 'application/pdf');

        $this->actingAs(User::factory()->create())->get(route('receipts.show', $receipt))->assertNotFound();
    }

    public function test_tenant_page_shows_a_receipt_button_with_its_month(): void
    {
        $payment = app(PaymentRecorder::class)->record($this->lease, 30000, PaymentMethod::Cash, now())->first();
        $month = ucfirst(CarbonImmutable::createFromFormat('!Y-m', $payment->due->period)->translatedFormat('F Y'));

        $this->get(PayLink::for($this->lease))->assertOk()->assertSeeInOrder(['Mes quittances', $month, '30 000 F payés', 'Voir la quittance']);
    }

    public function test_lease_page_shows_pay_link_and_receipt_links(): void
    {
        $this->actingAs($this->owner);
        app(PaymentRecorder::class)->record($this->lease, 30000, PaymentMethod::Cash, now());

        $this->get("/baux/{$this->lease->id}")->assertOk()->assertSee('Lien de paiement du locataire')->assertSee('wa.me/2290197000001', false)->assertSee('/quittances/', false);
    }

    public function test_owner_configures_momo_number_and_online_account(): void
    {
        $this->actingAs($this->owner);

        Livewire::test(PaymentAccounts::class)
            ->set('momoNumber', '01 66 00 00 01')->call('saveMomo')->assertHasNoErrors()
            ->set('provider', 'kkiapay')->set('publicKey', 'pk')->set('secretKey', 'sk_secret')->set('webhookSecret', 'wh')
            ->call('saveOnline')->assertHasNoErrors()->assertSee('/webhooks/paiements/kkiapay/', false);

        $this->assertSame('+2290166000001', PaymentAccount::firstWhere('provider', 'momo_direct')->momo_number);
        $this->assertSame('sk_secret', PaymentAccount::firstWhere('provider', 'kkiapay')->api_key);
        $this->get(PayLink::for($this->lease))->assertSee('Payer avec Mobile Money');
        Livewire::test(LeasePayment::class, ['lease' => $this->lease->id])->set('mode', 'direct')->assertSee('+2290166000001');
    }

    public function test_fedapay_signature_and_status_reread(): void
    {
        $gateway = new FedaPayGateway;
        $creds = new GatewayCredentials('fedapay', 'sk', null, 'whsec', true);
        $body = json_encode(['name' => 'transaction.approved', 'entity' => ['id' => 987]]);
        $t = time();
        $request = Request::create('/x', 'POST', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_FEDAPAY_SIGNATURE' => "t={$t},s=".hash_hmac('sha256', "{$t}.{$body}", 'whsec')], $body);

        $this->assertTrue($gateway->verifyWebhook($creds, $request));
        $this->assertSame('987', $gateway->webhookReference($request));
        $bad = Request::create('/x', 'POST', [], [], [], ['HTTP_X_FEDAPAY_SIGNATURE' => "t={$t},s=deadbeef"], $body);
        $this->assertFalse($gateway->verifyWebhook($creds, $bad));

        Http::fake(['sandbox-api.fedapay.com/v1/transactions/987' => Http::response(['v1/transaction' => ['id' => 987, 'status' => 'approved', 'amount' => 30000]])]);
        $status = $gateway->fetchStatus($creds, '987');
        $this->assertTrue($status->approved());
        $this->assertSame(30000, $status->amount);
    }

    public function test_webhook_of_one_owner_never_settles_the_payment_of_another(): void
    {
        $this->onlineAccount();
        Livewire::test(LeasePayment::class, ['lease' => $this->lease->id])->call('payOnline');
        $payment = Payment::sole();
        $ref = $payment->provider_ref;

        // Un autre propriétaire a, sur son propre compte marchand, une transaction approuvée de même numéro.
        $other = User::factory()->create();
        $account = PaymentAccount::create(['owner_id' => $other->id, 'provider' => 'fedapay', 'api_key' => 'sk2', 'webhook_secret' => 'wh2', 'sandbox' => true]);
        cache()->put("fake-gateway:{$ref}", ['status' => 'approved'] + cache()->get("fake-gateway:{$ref}"));

        $this->postJson(route('webhooks.payments', ['provider' => 'fedapay', 'account' => $account->id]), ['reference' => $ref], ['X-Fake-Signature' => FakeGateway::signature($ref)])
            ->assertOk()->assertJson(['settled' => false]);

        $this->assertSame(PaymentStatus::Pending, $payment->fresh()->status);
        $this->assertSame(0, $payment->due->fresh()->amount_paid);
    }

    public function test_online_payment_on_a_month_already_paid_keeps_the_real_amount(): void
    {
        $account = $this->onlineAccount();
        Livewire::test(LeasePayment::class, ['lease' => $this->lease->id])->call('payOnline');
        $online = Payment::sole();
        app(PaymentRecorder::class)->record($this->lease, 30000, PaymentMethod::Cash, now());

        app(PaymentRecorder::class)->settleGatewayPayment($account, $online->provider_ref, new GatewayStatus(GatewayStatus::APPROVED, 30000));

        $this->assertSame(30000, $online->fresh()->amount);
        $this->assertSame(30000, $online->due->fresh()->amount_paid);
        $this->assertSame(30000, AuditLog::firstWhere('action', 'payment.overpaid')->changes['excess']);
    }

    public function test_kkiapay_return_cannot_change_a_confirmed_payment(): void
    {
        $account = PaymentAccount::create(['owner_id' => $this->owner->id, 'provider' => 'kkiapay', 'api_key' => 'sk', 'public_key' => 'pk', 'webhook_secret' => 'wh', 'sandbox' => true]);
        $component = Livewire::test(LeasePayment::class, ['lease' => $this->lease->id])->call('payOnline');
        $payment = Payment::sole();
        $ref = $payment->provider_ref;
        app(PaymentRecorder::class)->settleGatewayPayment($account, $ref, new GatewayStatus(GatewayStatus::APPROVED, 30000));

        $component->call('kkiapayDone', $ref, 'autre-transaction');

        $this->assertSame($ref, $payment->fresh()->provider_ref);
    }

    public function test_public_links_work_for_a_visitor_logged_in_to_another_account(): void
    {
        app(PaymentRecorder::class)->record($this->lease, 30000, PaymentMethod::Cash, now());
        $receipt = Receipt::sole();
        $receipt->forceFill(['pdf_path' => null])->save();

        $this->actingAs(User::factory()->create());
        $this->get(PayLink::for($this->lease))->assertOk()->assertSee('Chambre 1');
        $this->get(ReceiptController::publicUrl($receipt))->assertOk()->assertHeader('Content-Type', 'application/pdf');
    }
}
