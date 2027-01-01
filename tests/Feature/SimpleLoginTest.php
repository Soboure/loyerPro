<?php

namespace Tests\Feature;

use App\Contracts\SmsSender;
use App\Livewire\Auth\ChoosePassword;
use App\Livewire\Auth\ForgotPassword;
use App\Livewire\Auth\Login;
use App\Livewire\Auth\Register;
use App\Livewire\Settings\Managers;
use App\Models\ManagerAccess;
use App\Models\User;
use App\Support\PasswordLink;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Livewire\Livewire;
use Tests\Fakes\FakeSmsSender;
use Tests\TestCase;

/** Parcours sans code SMS (AUTH_OTP=false, réglage par défaut). Avec code SMS : AuthTest. */
class SimpleLoginTest extends TestCase
{
    use RefreshDatabase;

    private FakeSmsSender $sms;

    protected function setUp(): void
    {
        parent::setUp();
        config(['auth.otp' => false]);
        $this->app->instance(SmsSender::class, $this->sms = new FakeSmsSender);
    }

    private function register(string $phone)
    {
        return Livewire::test(Register::class)
            ->set('name', 'Awa Dossou')->set('phone', $phone)
            ->set('password', 'secret123')->set('password_confirmation', 'secret123')
            ->call('submit');
    }

    private function addManager(User $owner, string $phone = '0166112233')
    {
        return Livewire::actingAs($owner)->test(Managers::class)->set('name', 'Paul')->set('phone', $phone)->call('add');
    }

    public function test_owner_registers_then_logs_in_without_any_code(): void
    {
        $this->get('/inscription')->assertSee('Créer mon compte')->assertDontSee('Recevoir le code');
        $this->register('01 97 11 22 33')->assertHasNoErrors()->assertRedirect(route('dashboard'));

        $user = User::firstWhere('phone', '+2290197112233');
        $this->assertAuthenticatedAs($user);
        $this->assertNull($user->phone_verified_at);

        $this->post('/deconnexion');
        Livewire::test(Login::class)->set('phone', '0197112233')->set('password', 'secret123')
            ->call('login')->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->assertEmpty($this->sms->sent);
    }

    public function test_registrations_are_limited_per_ip_address(): void
    {
        foreach (range(10, 9 + Register::MAX_PER_IP) as $i) {
            $this->register("01970000{$i}")->assertHasNoErrors();
        }

        $this->register('0197999999')->assertHasErrors('phone');
        $this->assertDatabaseCount('users', Register::MAX_PER_IP);
    }

    public function test_a_phone_number_alone_never_resets_a_password(): void
    {
        User::factory()->create(['phone' => '+2290197112233']);

        $this->get('/mot-de-passe-oublie')->assertOk()->assertSee('Contactez')->assertDontSee('Recevoir le code');
        Livewire::test(ForgotPassword::class)->set('phone', '0197112233')->call('sendCode')->assertForbidden();
        Livewire::test(ForgotPassword::class)->call('resetPassword')->assertForbidden();
    }

    public function test_support_link_sets_a_new_password_only_once(): void
    {
        $user = User::factory()->create(['phone' => '+2290197112233']);
        $link = PasswordLink::for($user);
        $version = PasswordLink::version($user);

        Artisan::call('loyerpro:mot-de-passe', ['telephone' => '0197112233']);
        $this->assertStringContainsString('/choisir-mot-de-passe/', Artisan::output());
        $this->artisan('loyerpro:mot-de-passe 0197999999')->assertFailed();

        $this->get($link)->assertOk()->assertSee('+2290197112233');
        $this->get(str_replace($version, str_repeat('a', 32), $link))->assertForbidden();

        $secondTab = Livewire::test(ChoosePassword::class, ['user' => $user, 'version' => $version]);
        Livewire::test(ChoosePassword::class, ['user' => $user, 'version' => $version])
            ->set('password', 'nouveau123')->set('password_confirmation', 'nouveau123')
            ->call('save')->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);

        $secondTab->set('password', 'pirate1234')->set('password_confirmation', 'pirate1234')->call('save')->assertForbidden();
        $this->post('/deconnexion');
        $this->get($link)->assertForbidden();
    }

    public function test_owner_shares_the_link_with_a_new_manager(): void
    {
        $owner = User::factory()->create();
        $this->givePlan($owner);

        $page = $this->addManager($owner)->assertHasNoErrors()->assertSee('Envoyer sur WhatsApp');
        $manager = User::firstWhere('phone', '+2290166112233');
        $this->assertNull($manager->password);
        $this->assertSame(PasswordLink::for($manager), $page->get('inviteLink'));
        $this->assertEmpty($this->sms->sent);

        // Accès retiré puis rendu par le même propriétaire, mot de passe déjà choisi : simple lien de connexion.
        $manager->update(['password' => 'secret123']);
        $page->call('revoke', ManagerAccess::first()->id);
        $this->addManager($owner)->assertHasNoErrors()->assertSet('inviteLink', route('login'));
    }

    public function test_an_unverified_manager_account_cannot_reach_another_owner(): void
    {
        [$first, $second] = User::factory()->count(2)->create();
        $this->givePlan($first);
        $this->givePlan($second);

        $this->addManager($first)->assertHasNoErrors();
        $this->addManager($second)->assertHasErrors('phone')->assertSet('inviteLink', null);
        $this->assertDatabaseCount('manager_access', 1);
    }
}
