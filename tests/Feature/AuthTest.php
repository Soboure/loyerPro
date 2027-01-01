<?php

namespace Tests\Feature;

use App\Contracts\SmsSender;
use App\Livewire\Auth\ForgotPassword;
use App\Livewire\Auth\Login;
use App\Livewire\Auth\Register;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\Fakes\FakeSmsSender;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    private FakeSmsSender $sms;

    protected function setUp(): void
    {
        parent::setUp();
        config(['auth.otp' => true]);
        $this->sms = new FakeSmsSender;
        $this->app->instance(SmsSender::class, $this->sms);
    }

    public function test_guest_pages_render_and_app_requires_login(): void
    {
        $this->get('/connexion')->assertOk()->assertSee('Connexion');
        $this->get('/inscription')->assertOk();
        $this->get('/mot-de-passe-oublie')->assertOk();
        $this->get('/tableau-de-bord')->assertRedirect('/connexion');
        $this->get('/')->assertOk()->assertSee('Créer mon compte gratuit')->assertSee('/inscription')->assertSee('/connexion');
    }

    public function test_owner_registers_with_phone_and_otp(): void
    {
        $component = Livewire::test(Register::class)
            ->set('name', 'Awa Dossou')
            ->set('phone', '01 97 11 22 33')
            ->set('password', 'secret123')
            ->set('password_confirmation', 'secret123')
            ->call('submit')
            ->assertHasNoErrors()
            ->assertSet('step', 'code')
            ->assertSet('normalizedPhone', '+2290197112233');

        $this->assertSame('+2290197112233', $this->sms->sent[0]['phone']);

        $component->set('code', '000000')->call('verify')->assertHasErrors('code');
        $this->assertGuest();

        $component->set('code', $this->sms->lastCode())->call('verify')->assertRedirect(route('dashboard'));

        $user = User::where('phone', '+2290197112233')->first();
        $this->assertNotNull($user->phone_verified_at);
        $this->assertTrue($user->isOwner());
        $this->assertTrue(Hash::check('secret123', $user->password));
        $this->assertAuthenticatedAs($user);
    }

    public function test_registration_rejects_existing_phone_and_invalid_number(): void
    {
        User::factory()->create(['phone' => '+2290197112233']);

        Livewire::test(Register::class)
            ->set('name', 'X')->set('password', 'secret123')->set('password_confirmation', 'secret123')
            ->set('phone', '0197112233')->call('submit')->assertHasErrors('phone')
            ->set('phone', '123')->call('submit')->assertHasErrors('phone');

        $this->assertEmpty($this->sms->sent);
    }

    public function test_otp_sending_is_rate_limited(): void
    {
        $component = Livewire::test(Register::class)
            ->set('name', 'X')->set('phone', '0197112233')
            ->set('password', 'secret123')->set('password_confirmation', 'secret123')
            ->call('submit');

        $component->call('resend')->call('resend')->assertHasNoErrors();
        $component->call('resend')->assertHasErrors('code');

        $this->assertCount(3, $this->sms->sent);
    }

    public function test_otp_is_locked_after_five_wrong_attempts(): void
    {
        $component = Livewire::test(Register::class)
            ->set('name', 'X')->set('phone', '0197112233')
            ->set('password', 'secret123')->set('password_confirmation', 'secret123')
            ->call('submit');
        $good = $this->sms->lastCode();
        $bad = $good === '111111' ? '222222' : '111111';

        foreach (range(1, 5) as $i) {
            $component->set('code', $bad)->call('verify');
        }

        $component->set('code', $good)->call('verify')->assertHasErrors('code');
        $this->assertGuest();
    }

    public function test_login_with_phone_and_password(): void
    {
        $user = User::factory()->create(['phone' => '+2290197112233', 'password' => 'secret123']);

        Livewire::test(Login::class)
            ->set('phone', '01 97 11 22 33')->set('password', 'mauvais')
            ->call('login')->assertHasErrors('phone');
        $this->assertGuest();

        Livewire::test(Login::class)
            ->set('phone', '01 97 11 22 33')->set('password', 'secret123')
            ->call('login')->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_login_is_throttled(): void
    {
        User::factory()->create(['phone' => '+2290197112233']);
        $component = Livewire::test(Login::class)->set('phone', '0197112233')->set('password', 'faux');

        foreach (range(1, 5) as $i) {
            $component->call('login');
        }

        $component->call('login')->assertHasErrors('phone');
        $this->assertStringContainsString('Trop de tentatives', $component->errors()->first('phone'));
    }

    public function test_password_reset_with_otp(): void
    {
        $user = User::factory()->create(['phone' => '+2290197112233']);

        $component = Livewire::test(ForgotPassword::class)
            ->set('phone', '0197112233')->call('sendCode')->assertSet('step', 'reset');

        $component->set('code', $this->sms->lastCode())
            ->set('password', 'nouveau123')->set('password_confirmation', 'nouveau123')
            ->call('resetPassword')->assertRedirect(route('dashboard'));

        $this->assertTrue(Hash::check('nouveau123', $user->fresh()->password));
    }

    public function test_password_reset_does_not_reveal_unknown_numbers(): void
    {
        Livewire::test(ForgotPassword::class)
            ->set('phone', '0197999999')->call('sendCode')
            ->assertHasNoErrors()->assertSet('step', 'reset');

        $this->assertEmpty($this->sms->sent);
    }

    public function test_logout(): void
    {
        $this->actingAs(User::factory()->create())->post('/deconnexion')->assertRedirect('/connexion');
        $this->assertGuest();
    }

    public function test_verified_phone_cannot_be_changed_from_the_browser(): void
    {
        $this->expectException(CannotUpdateLockedPropertyException::class);

        Livewire::test(Register::class)->set('normalizedPhone', '+2290199999999');
    }
}
