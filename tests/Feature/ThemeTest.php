<?php

namespace Tests\Feature;

use App\Support\Theme;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ThemeTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_palette_comes_from_config(): void
    {
        $this->get('/')->assertOk()->assertSee('data-theme="ocre"', false)->assertSee('/icons/ocre/apple-touch-icon.png', false);

        config(['theme.default' => 'vert']);
        $this->get('/')->assertSee('data-theme="vert"', false)->assertSee('/icons/vert/apple-touch-icon.png', false);

        config(['theme.default' => 'marine']);
        $this->get('/')->assertSee('data-theme="marine"', false)->assertSee('#faf6f1');
    }

    public function test_unknown_config_value_falls_back_to_ocre(): void
    {
        config(['theme.default' => 'rose']);
        $this->get('/')->assertSee('data-theme="ocre"', false);
    }

    public function test_query_parameter_switches_palette_and_is_remembered_in_a_cookie(): void
    {
        $this->get('/?palette=marine')
            ->assertSee('data-theme="marine"', false)
            ->assertCookie(Theme::COOKIE, 'marine');

        $this->withCookie(Theme::COOKIE, 'marine')->get('/connexion')->assertSee('data-theme="marine"', false);
        $this->withCookie(Theme::COOKIE, 'rose')->get('/')->assertSee('data-theme="ocre"', false);
        $this->get('/?palette=vert')->assertSee('data-theme="vert"', false)->assertCookie(Theme::COOKIE, 'vert');

        $this->withCookie(Theme::COOKIE, 'marine')->get('/?palette=defaut')
            ->assertSee('data-theme="ocre"', false)
            ->assertCookieExpired(Theme::COOKIE);
    }
}
