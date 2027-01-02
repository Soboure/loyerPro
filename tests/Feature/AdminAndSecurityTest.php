<?php

namespace Tests\Feature;

use App\Enums\SubscriptionPlan;
use App\Enums\UserRole;
use App\Livewire\Admin\Dashboard as AdminDashboard;
use App\Models\User;
use App\Services\Billing\Plans;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminAndSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_admin_reaches_back_office(): void
    {
        $owner = User::factory()->create();
        $this->actingAs($owner)->get('/admin')->assertForbidden();
        $this->get('/admin/modeles-whatsapp')->assertForbidden();

        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $this->actingAs($admin)->get('/admin')->assertOk()->assertSee('Back-office')->assertSee($owner->name);
        $this->get('/admin/modeles-whatsapp')->assertOk()->assertSee('loyerpro_rappel_j_moins_3');
    }

    public function test_admin_offers_a_month_and_searches(): void
    {
        $owner = User::factory()->create(['name' => 'Mme Adjovi']);
        User::factory()->create(['name' => 'Autre Personne']);
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));

        Livewire::test(AdminDashboard::class)
            ->set('search', 'Adjovi')->assertSee('Mme Adjovi')->assertDontSee('Autre Personne')
            ->call('offer', $owner->id, 'pro')->assertSee('1 mois Pro offert');

        $this->assertSame(SubscriptionPlan::Pro, Plans::planFor($owner->id));
        $this->assertDatabaseHas('audit_logs', ['action' => 'admin.subscription_offered']);
    }

    public function test_admin_command_creates_super_admin(): void
    {
        $this->artisan('loyerpro:admin', ['telephone' => '01 99 88 77 66'])
            ->expectsQuestion('Mot de passe (8 caractères minimum)', 'secret123')
            ->assertSuccessful();

        $this->assertSame(UserRole::Admin, User::firstWhere('phone', '+2290199887766')->role);
    }

    public function test_security_headers_are_sent(): void
    {
        $this->get('/connexion')->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_admin_link_only_for_admin(): void
    {
        $this->actingAs(User::factory()->create())->get('/tableau-de-bord')->assertDontSee(route('admin'));
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]))->get('/tableau-de-bord')->assertSee(route('admin'));
    }
}
