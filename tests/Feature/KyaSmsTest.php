<?php

namespace Tests\Feature;

use App\Contracts\SmsSender;
use App\Exceptions\SmsNotSent;
use App\Livewire\Auth\ForgotPassword;
use App\Livewire\Auth\Login;
use App\Livewire\Auth\Register;
use App\Livewire\Settings\Managers;
use App\Models\User;
use App\Services\OtpService;
use App\Services\Sms\KyaSmsSender;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\Fakes\FakeSmsSender;
use Tests\TestCase;

class KyaSmsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['auth.otp' => true]);
        config(['services.sms.driver' => 'kya', 'services.sms.kya.api_key' => 'cle-test', 'services.sms.kya.sender' => 'LoyerPro']);
        Http::preventStrayRequests();
    }

    private function accept(): void
    {
        Http::fake(['route.kyasms.com/*' => Http::response(['reason' => 'success', 'data' => [['messageId' => 'm1', 'status' => 'PENDING']]])]);
    }

    public function test_it_sends_the_code_through_kya_sms(): void
    {
        $this->accept();
        $this->assertInstanceOf(KyaSmsSender::class, app(SmsSender::class));

        app(OtpService::class)->send('+2290197112233', 'register');

        Http::assertSent(fn (Request $r) => $r->url() === 'https://route.kyasms.com/api/v3/sms/send'
            && $r->hasHeader('APIKEY', 'cle-test')
            && $r['from'] === 'LoyerPro'
            && $r['to'] === '2290197112233'
            && preg_match('/\b\d{6}\b/', $r['message'])
            && mb_strlen($r['message']) <= 160); // un seul SMS facturé
    }

    public function test_provider_errors_are_reported(): void
    {
        Http::fake(['route.kyasms.com/*' => Http::sequence()
            ->push(['message' => 'x'], 402)
            ->push(['reason' => 'failed'], 200)
            ->pushFailedConnection()]);

        foreach (['solde insuffisant', 'failed', 'injoignable'] as $expected) {
            try {
                app(SmsSender::class)->send('+2290197112233', 'Test');
                $this->fail('SmsNotSent attendue.');
            } catch (SmsNotSent $e) {
                $this->assertStringContainsString($expected, $e->getMessage());
            }
        }
    }

    public function test_missing_key_never_calls_the_provider(): void
    {
        config(['services.sms.kya.api_key' => null]);
        $this->expectException(SmsNotSent::class);
        app(SmsSender::class)->send('+2290197112233', 'Test');
    }

    public function test_screens_show_a_clear_message_when_the_sms_fails(): void
    {
        Http::fake(['route.kyasms.com/*' => Http::response([], 500)]);

        Livewire::test(Register::class)
            ->set('name', 'Awa')->set('phone', '0197112233')
            ->set('password', 'secret123')->set('password_confirmation', 'secret123')
            ->call('submit')
            ->assertHasErrors('phone')->assertSee(SmsNotSent::USER_MESSAGE)->assertSet('step', 'details');

        $owner = User::factory()->create(['phone' => '+2290197445566']);
        Livewire::test(ForgotPassword::class)
            ->set('phone', '0197445566')->call('sendCode')
            ->assertHasErrors('phone')->assertSet('step', 'phone');

        $this->givePlan($owner, 'pro');
        $this->actingAs($owner);
        Livewire::test(Managers::class)
            ->set('name', 'Paul')->set('phone', '0166112233')->call('add')
            ->assertHasNoErrors()->assertSee('envoyez-lui ce lien')->assertSee(route('password.forgot'));
        $this->assertDatabaseHas('users', ['phone' => '+2290166112233']);
    }

    public function test_sending_is_limited_per_ip_address(): void
    {
        $this->app->instance(SmsSender::class, $sms = new FakeSmsSender);
        $otp = app(OtpService::class);

        foreach (range(1, OtpService::MAX_SENDS_PER_IP) as $i) {
            $this->assertTrue($otp->send('+22901970000'.str_pad((string) $i, 2, '0', STR_PAD_LEFT), 'register'));
        }

        $this->assertFalse($otp->send('+2290197999999', 'register'));
        $this->assertCount(OtpService::MAX_SENDS_PER_IP, $sms->sent);
        $this->assertGreaterThan(0, $otp->availableIn('+2290197999999', 'register'));
    }

    public function test_test_command(): void
    {
        $this->accept();
        $this->artisan('loyerpro:sms 0197112233')->assertSuccessful();
        Http::assertSentCount(1);

        $this->artisan('loyerpro:sms 12')->assertFailed();
        Http::assertSentCount(1);
    }

    public function test_only_configured_countries_can_ask_for_a_code(): void
    {
        $this->app->instance(SmsSender::class, $sms = new FakeSmsSender);
        $register = Livewire::test(Register::class)
            ->set('name', 'Awa')->set('phone', '+33 6 12 34 56 78')
            ->set('password', 'secret123')->set('password_confirmation', 'secret123');

        config(['services.sms.countries' => ['229']]);
        $register->call('submit')->assertHasErrors('phone')->assertSee('pas encore disponible');
        Livewire::test(ForgotPassword::class)->set('phone', '+33612345678')->call('sendCode')->assertHasErrors('phone');
        $this->assertEmpty($sms->sent);

        config(['services.sms.countries' => []]); // réglage par défaut : tous les pays
        $register->call('submit')->assertHasNoErrors()->assertSet('step', 'code');
        $this->assertSame('+33612345678', $sms->sent[0]['phone']);
    }

    public function test_an_ivorian_owner_registers_and_logs_in_with_a_local_number(): void
    {
        $this->app->instance(SmsSender::class, $sms = new FakeSmsSender);
        $this->get('/inscription')->assertOk()->assertSee('Côte d\'Ivoire');

        // 01… existe aussi au Bénin : sans le pays, le code partirait chez quelqu'un d'autre.
        Livewire::test(Register::class)
            ->assertSet('country', '229')
            ->set('name', 'Aya')->set('country', '225')->set('phone', '01 02 03 04 05')
            ->set('password', 'secret123')->set('password_confirmation', 'secret123')
            ->call('submit')->assertHasNoErrors()->assertSet('normalizedPhone', '+2250102030405');
        $this->assertSame('+2250102030405', $sms->sent[0]['phone']);

        $owner = User::factory()->create(['phone' => '+2250102030405', 'password' => 'secret123']);
        Livewire::withCookie('pays', '225')->test(Login::class)
            ->assertSet('country', '225')
            ->set('phone', '0102030405')->set('password', 'secret123')
            ->call('login')->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($owner);
    }
}
