<?php

namespace Tests\Feature;

use App\Contracts\SmsSender;
use App\Livewire\Auth\Register;
use App\Services\Sms\ScreenSmsSender;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TestServerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['auth.otp' => true]);
    }

    public function test_screen_driver_shows_the_code_and_a_test_banner(): void
    {
        config(['services.sms.driver' => 'screen']);
        $this->assertInstanceOf(ScreenSmsSender::class, app(SmsSender::class));

        $this->get('/connexion')->assertOk()->assertSee('Serveur de test');

        Livewire::test(Register::class)
            ->set('name', 'Awa Dossou')
            ->set('phone', '01 97 11 22 33')
            ->set('password', 'secret123')
            ->set('password_confirmation', 'secret123')
            ->call('submit')
            ->assertSet('step', 'code')
            ->assertSee('Mode test : SMS non envoyé')
            ->assertSeeHtml('votre code est');
    }

    public function test_log_driver_shows_nothing(): void
    {
        $this->get('/connexion')->assertOk()->assertDontSee('Serveur de test');

        Livewire::test(Register::class)
            ->set('name', 'Awa Dossou')
            ->set('phone', '01 97 11 22 33')
            ->set('password', 'secret123')
            ->set('password_confirmation', 'secret123')
            ->call('submit')
            ->assertSet('step', 'code')
            ->assertDontSee('Mode test');
    }
}
