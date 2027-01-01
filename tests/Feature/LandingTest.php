<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LandingTest extends TestCase
{
    use RefreshDatabase;

    public function test_visitors_see_the_landing_page_with_prices_from_the_plans(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Encaissez vos loyers sans courir après vos locataires')
            ->assertSee('Découverte')
            ->assertSeeInOrder(['Essentiel', '3 000 F', 'Le meilleur choix', 'Pro', '4 000 F', 'Premium', '10 000 F'], false)
            ->assertSee(route('register'))
            ->assertSee(route('login'));
    }

    public function test_logged_in_users_go_to_the_dashboard(): void
    {
        $this->actingAs(User::factory()->create())->get('/')->assertRedirect(route('dashboard'));
    }
}
