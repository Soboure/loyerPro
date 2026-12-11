<?php

namespace Tests\Feature;

use App\Contracts\WhatsAppSender;
use App\Enums\DueStatus;
use App\Enums\NotificationKind;
use App\Enums\NotificationStatus;
use App\Enums\PaymentMethod;
use App\Enums\PropertyType;
use App\Enums\UnitType;
use App\Models\Due;
use App\Models\Lease;
use App\Models\Notification;
use App\Models\Property;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Notifications\RentMessages;
use App\Services\Rent\LeaseManager;
use App\Services\Rent\PaymentRecorder;
use App\Services\WhatsApp\CloudWhatsAppSender;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class FakeWhatsApp implements WhatsAppSender
{
    public array $sent = [];

    public bool $fail = false;

    private int $counter = 0;

    public function sendTemplate(string $phone, string $template, array $params, ?array $document = null): string
    {
        if ($this->fail) {
            throw new RuntimeException('réseau');
        }
        $this->sent[] = compact('phone', 'template', 'params', 'document');

        return 'wamid.'.++$this->counter;
    }
}

class WhatsAppTest extends TestCase
{
    use RefreshDatabase;

    private FakeWhatsApp $wa;

    private User $owner;

    private Tenant $tenant;

    private Lease $lease;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->wa = new FakeWhatsApp;
        $this->app->instance(WhatsAppSender::class, $this->wa);
        $this->travelTo(CarbonImmutable::parse('2027-03-02 08:00'));

        $this->owner = User::factory()->create(['name' => 'Mme Adjovi', 'phone' => '+2290190000009']);
        $this->givePlan($this->owner);
        $property = Property::create(['owner_id' => $this->owner->id, 'name' => 'Maison', 'city' => 'Cotonou', 'type' => PropertyType::Maison]);
        $unit = $property->units()->create(['label' => 'Chambre 1', 'type' => UnitType::ChambreSalon, 'default_rent' => 30000]);
        $this->tenant = Tenant::create(['owner_id' => $this->owner->id, 'name' => 'Koffi', 'phone' => '+2290197000001', 'whatsapp_opt_in' => true]);
        $this->lease = app(LeaseManager::class)->start($unit, $this->tenant, [
            'rent_amount' => 30000, 'due_day' => 5, 'deposit_amount' => 0, 'advance_months' => 0, 'start_date' => '2027-02-01',
        ]);
    }

    private function templates(): array
    {
        return array_column($this->wa->sent, 'template');
    }

    public function test_welcome_message_is_sent_when_lease_starts_with_consent(): void
    {
        $this->assertSame(['loyerpro_bienvenue'], $this->templates());
        $this->assertSame('+2290197000001', $this->wa->sent[0]['phone']);
        $this->assertStringContainsString('/payer/', $this->wa->sent[0]['params'][3]);
        $this->assertDatabaseHas('notifications', ['kind' => 'welcome', 'status' => 'sent', 'provider_message_id' => 'wamid.1']);
    }

    public function test_daily_run_marks_overdue_and_sends_each_reminder_once(): void
    {
        $this->wa->sent = [];
        $march = Due::where('period', '2027-03')->first(); // échéance le 5 mars

        // J-3 (2 mars) : rappel pour mars ; février (5 fév.) passe en retard, J+25 → pas de rappel.
        app(RentMessages::class)->daily();
        $this->assertSame(DueStatus::Overdue, Due::where('period', '2027-02')->first()->status);
        $this->assertSame(['loyerpro_rappel_j_moins_3'], $this->templates());
        $this->assertSame(['Koffi', 'mars 2027', '30 000', '5 mars'], array_slice($this->wa->sent[0]['params'], 0, 4));

        // Relancé le même jour : aucun doublon.
        app(RentMessages::class)->daily();
        $this->assertCount(1, $this->wa->sent);

        foreach (['2027-03-05' => 'loyerpro_rappel_j', '2027-03-08' => 'loyerpro_relance_j_plus_3', '2027-03-12' => 'loyerpro_relance_j_plus_7'] as $day => $template) {
            $this->travelTo(CarbonImmutable::parse("$day 08:00"));
            $this->artisan('loyers:rappels')->assertSuccessful();
            $this->assertSame($template, last($this->templates()));
        }
        $this->assertSame(4, Notification::where('due_id', $march->id)->count());
        $this->assertSame(DueStatus::Overdue, $march->fresh()->status);
    }

    public function test_no_reminder_without_consent_or_when_paid(): void
    {
        $this->wa->sent = [];
        $this->tenant->update(['whatsapp_opt_in' => false]);
        app(RentMessages::class)->daily();
        $this->assertSame([], $this->wa->sent);

        $this->tenant->update(['whatsapp_opt_in' => true]);
        $this->actingAs($this->owner);
        app(PaymentRecorder::class)->record($this->lease, 60000, PaymentMethod::Cash, now());
        $this->wa->sent = [];
        auth()->logout();
        app(RentMessages::class)->daily();
        $this->assertSame([], $this->wa->sent);
    }

    public function test_payment_sends_receipt_pdf_to_tenant_and_notifies_owner(): void
    {
        $this->wa->sent = [];
        $this->actingAs($this->owner);
        app(PaymentRecorder::class)->record($this->lease, 20000, PaymentMethod::Cash, now());

        $this->assertSame(['loyerpro_quittance', 'loyerpro_paiement_recu'], $this->templates());
        $receipt = $this->wa->sent[0];
        $this->assertStringContainsString('/q/', $receipt['document']['link']);
        $this->assertStringEndsWith('.pdf', $receipt['document']['filename']);
        $this->assertSame('+2290190000009', $this->wa->sent[1]['phone']);
        $this->assertSame(['Koffi', '20 000', 'février 2027', 'Chambre 1', '10 000'], $this->wa->sent[1]['params']);

        // Deuxième paiement partiel sur la même échéance : nouvelle quittance, pas bloquée par l'anti-doublon.
        app(PaymentRecorder::class)->record($this->lease, 10000, PaymentMethod::Cash, now());
        $this->assertCount(4, $this->wa->sent);
    }

    public function test_failed_message_is_retried_at_night(): void
    {
        $this->wa->sent = [];
        $this->wa->fail = true;
        app(RentMessages::class)->daily();
        $n = Notification::where('kind', NotificationKind::ReminderJMinus3)->first();
        $this->assertSame(NotificationStatus::Failed, $n->status);
        $this->assertSame(1, $n->attempts);

        $this->wa->fail = false;
        $this->artisan('notifications:relancer')->assertSuccessful();
        $this->assertSame(NotificationStatus::Sent, $n->fresh()->status);
        $this->assertSame(2, $n->fresh()->attempts);
        $this->assertSame('loyerpro_rappel_j_moins_3', last($this->templates()));
    }

    public function test_monthly_summary_lists_late_tenants(): void
    {
        $this->wa->sent = [];
        $this->travelTo(CarbonImmutable::parse('2027-03-10 09:00'));
        $this->artisan('loyers:resume')->assertSuccessful();

        $this->assertSame(['loyerpro_resume_mensuel'], $this->templates());
        $this->assertSame(['mars 2027', '0', '30 000', '0', '60 000', 'Koffi 60 000 F'], $this->wa->sent[0]['params']);

        $this->artisan('loyers:resume'); // pas deux fois le même mois
        $this->assertCount(1, $this->wa->sent);
    }

    public function test_webhook_verification_statuses_and_stop(): void
    {
        config(['whatsapp.cloud.verify_token' => 'tok', 'whatsapp.cloud.app_secret' => 'appsecret']);
        $this->get('/webhooks/whatsapp?hub.mode=subscribe&hub.verify_token=tok&hub.challenge=42')->assertOk()->assertSee('42');
        $this->get('/webhooks/whatsapp?hub.mode=subscribe&hub.verify_token=bad&hub.challenge=42')->assertForbidden();

        $payload = ['entry' => [['changes' => [['value' => [
            'statuses' => [['id' => 'wamid.1', 'status' => 'read'], ['id' => 'wamid.1', 'status' => 'delivered']],
            'messages' => [['from' => '2290197000001', 'type' => 'text', 'text' => ['body' => ' stop ']]],
        ]]]]]];
        $body = json_encode($payload);

        $this->call('POST', '/webhooks/whatsapp', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_HUB_SIGNATURE_256' => 'sha256=bad'], $body)->assertUnauthorized();

        $sig = 'sha256='.hash_hmac('sha256', $body, 'appsecret');
        $this->call('POST', '/webhooks/whatsapp', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_HUB_SIGNATURE_256' => $sig], $body)->assertOk();

        $this->assertSame(NotificationStatus::Read, Notification::where('provider_message_id', 'wamid.1')->first()->status);
        $this->assertFalse($this->tenant->fresh()->whatsapp_opt_in);
        $this->assertDatabaseHas('audit_logs', ['action' => 'tenant.whatsapp_stop']);
    }

    public function test_cloud_driver_sends_template_with_document(): void
    {
        config(['whatsapp.cloud.phone_number_id' => '123', 'whatsapp.cloud.token' => 'EAAG']);
        Http::fake(['graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.XYZ']]])]);

        $id = (new CloudWhatsAppSender)->sendTemplate('+2290197000001', 'loyerpro_quittance', ["Koffi\nA", '20 000'], ['link' => 'https://x/q.pdf', 'filename' => 'q.pdf']);

        $this->assertSame('wamid.XYZ', $id);
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/123/messages')
            && $r['to'] === '2290197000001'
            && $r['template']['components'][0]['parameters'][0]['document']['filename'] === 'q.pdf'
            && $r['template']['components'][1]['parameters'][0]['text'] === 'Koffi A');
    }

    public function test_lease_page_lists_messages(): void
    {
        $this->actingAs($this->owner);
        $this->get("/baux/{$this->lease->id}")->assertOk()->assertSee('Messages WhatsApp')->assertSee('Bienvenue');
    }
}
