<?php

namespace Tests\Feature;

use App\Contracts\SmsSender;
use App\Exceptions\SmsNotSent;
use App\Services\OtpService;
use App\Services\Sms\BeemSmsSender;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BeemSmsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['auth.otp' => true]);
        config(['services.sms.driver' => 'beem', 'services.sms.beem.username' => 'loyerpro', 'services.sms.beem.password' => 'secret-beem', 'services.sms.beem.sender' => 'LoyerPro']);
        Http::preventStrayRequests();
    }

    public function test_it_sends_the_code_through_beem(): void
    {
        Http::fake(['api.blsmsgw.com:8443/*' => Http::response(['results' => [['status' => '0', 'msgid' => '124365', 'statustext' => 'OK']], 'balance' => '10'])]);
        $this->assertInstanceOf(BeemSmsSender::class, app(SmsSender::class));

        $this->assertTrue(app(OtpService::class)->send('+2250701020304', 'register'));

        Http::assertSent(fn (Request $r) => $r->url() === 'https://api.blsmsgw.com:8443/bin/send.json'
            && $r->isForm()
            && $r['USERNAME'] === 'loyerpro'
            && $r['PASSWORD'] === 'secret-beem'
            && $r['SOURCEADDR'] === 'LoyerPro'
            && $r['DESTADDR'] === '2250701020304'
            && preg_match('/\b\d{6}\b/', $r['MESSAGE'])
            && mb_check_encoding($r['MESSAGE'], 'ASCII')
            && strlen($r['MESSAGE']) <= 160); // un seul SMS facturé
    }

    public function test_provider_errors_are_reported_without_the_password(): void
    {
        Http::fake(['api.blsmsgw.com:8443/*' => Http::sequence()
            ->push(['results' => [['status' => '16', 'msgid' => '-1', 'statustext' => 'No credits']]], 200)
            ->push(['results' => [['status' => '10', 'msgid' => '-1', 'statustext' => 'Access denied']]], 200)
            ->push(['results' => [['status' => '2', 'msgid' => '-1', 'statustext' => 'Recipient (DESTADDR) is missing']]], 200)
            ->push(['error' => 'Authentication failed'], 401)
            ->push('OK', 200)
            ->pushFailedConnection()]);

        foreach (['crédit épuisé', 'identifiants refusés', 'DESTADDR', 'identifiants refusés', 'réponse inattendue', 'injoignable'] as $expected) {
            try {
                app(SmsSender::class)->send('+2290197112233', 'Test');
                $this->fail('SmsNotSent attendue.');
            } catch (SmsNotSent $e) {
                $this->assertStringContainsString($expected, $e->getMessage());
                $this->assertStringNotContainsString('secret-beem', (string) $e->getMessage());
            }
        }
    }

    public function test_missing_credentials_never_call_the_provider(): void
    {
        config(['services.sms.beem.password' => null]);
        $this->expectException(SmsNotSent::class);
        app(SmsSender::class)->send('+2290197112233', 'Test');
    }
}
