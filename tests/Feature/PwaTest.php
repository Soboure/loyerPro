<?php

namespace Tests\Feature;

use App\Enums\PropertyType;
use App\Enums\UnitType;
use App\Models\Property;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Rent\LeaseManager;
use App\Support\PayLink;
use App\Support\Theme;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Application installable (PWA) : manifest, icônes, service worker, affichage mobile. */
class PwaTest extends TestCase
{
    use RefreshDatabase;

    public function test_manifest_is_complete_and_follows_the_palette(): void
    {
        $response = $this->get('/manifest.webmanifest?t=ocre')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/manifest+json');

        $manifest = $response->json();
        $this->assertSame('standalone', $manifest['display']);
        $this->assertSame('/', $manifest['scope']);
        $this->assertStringStartsWith('/tableau-de-bord', $manifest['start_url']);
        $this->assertSame('fr', $manifest['lang']);
        $this->assertSame('#1b2a4a', $manifest['theme_color']);
        $this->assertSame('#faf7f0', $manifest['background_color']);

        $icons = collect($manifest['icons']);
        $this->assertTrue($icons->contains(fn ($i) => $i['sizes'] === '192x192' && $i['purpose'] === 'any'));
        $this->assertTrue($icons->contains(fn ($i) => $i['sizes'] === '512x512' && $i['purpose'] === 'any'));
        $this->assertTrue($icons->contains(fn ($i) => $i['sizes'] === '512x512' && $i['purpose'] === 'maskable'));
        foreach ($icons as $icon) {
            $this->assertFileExists(public_path(ltrim($icon['src'], '/')), $icon['src']);
        }

        $vert = $this->get('/manifest.webmanifest?t=vert')->json();
        $this->assertSame('#1a412b', $vert['theme_color']);
        $this->assertStringStartsWith('/icons/vert/', $vert['icons'][0]['src']);

        // Palette inconnue : palette par défaut.
        $this->assertSame('#1b2a4a', $this->get('/manifest.webmanifest?t=rose')->json('theme_color'));
    }

    public function test_every_palette_has_its_icons(): void
    {
        foreach (Theme::available() as $palette) {
            foreach (['icon.svg', 'icon-192.png', 'icon-512.png', 'maskable-192.png', 'maskable-512.png', 'apple-touch-icon.png', 'favicon-32.png'] as $file) {
                $this->assertFileExists(public_path("icons/$palette/$file"));
            }
            $this->assertNotEmpty(config("theme.palettes.$palette.header"));
            $this->assertNotEmpty(config("theme.palettes.$palette.background"));
        }
    }

    public function test_app_pages_link_the_manifest_with_mobile_settings(): void
    {
        $owner = User::factory()->create();

        $this->actingAs($owner)->get('/tableau-de-bord')->assertOk()
            ->assertSee('viewport-fit=cover', false)
            ->assertSee('rel="manifest" href="/manifest.webmanifest?t=ocre"', false)
            ->assertSee('<meta name="theme-color" content="#1b2a4a">', false)
            ->assertSee('rel="apple-touch-icon"', false)
            ->assertSee('apple-mobile-web-app-capable', false)
            ->assertSee('Menu du téléphone')
            ->assertSee('data-pwa-banner', false)
            ->assertSee('data-pwa-offline', false);

        $this->withCookie(Theme::COOKIE, 'vert')->actingAs($owner)->get('/tableau-de-bord')
            ->assertSee('<meta name="theme-color" content="#1a412b">', false)
            ->assertSee('t=vert', false);
    }

    public function test_login_page_is_installable_but_tenant_payment_page_is_not(): void
    {
        $this->get('/connexion')->assertOk()->assertSee('rel="manifest"', false)->assertSee('#faf7f0')->assertSee('data-pwa-banner', false);
        $this->get('/')->assertOk()->assertSee('rel="manifest"', false)
            ->assertSee('id="application"', false)->assertSee('Installer LoyerPro')
            ->assertSee('data-pwa-install-menu', false)->assertSee('data-pwa-banner', false);

        $owner = User::factory()->create();
        $property = Property::create(['owner_id' => $owner->id, 'name' => 'Maison', 'city' => 'Cotonou', 'type' => PropertyType::Maison]);
        $unit = $property->units()->create(['label' => 'Chambre 1', 'type' => UnitType::ChambreSalon, 'default_rent' => 30000]);
        $tenant = Tenant::create(['owner_id' => $owner->id, 'name' => 'Koffi', 'phone' => '+2290197000001']);
        $lease = app(LeaseManager::class)->start($unit, $tenant, [
            'rent_amount' => 30000, 'due_day' => 5, 'deposit_amount' => 0, 'advance_months' => 0, 'start_date' => now()->startOfMonth()->toDateString(),
        ]);

        $this->get(PayLink::for($lease))->assertOk()
            ->assertSee('theme-color', false)
            ->assertDontSee('rel="manifest"', false)
            ->assertDontSee('data-pwa-banner', false);
    }

    public function test_service_worker_only_caches_static_files_and_offline_page(): void
    {
        $sw = file_get_contents(public_path('sw.js'));

        $this->assertStringContainsString("'/offline.html'", $sw);
        $this->assertStringContainsString("request.mode === 'navigate'", $sw);
        $this->assertStringContainsString("url.pathname.startsWith('/build/assets/')", $sw);
        $this->assertStringContainsString("request.method !== 'GET'", $sw);
        // Une seule écriture en cache, réservée aux fichiers statiques : jamais de page, de Livewire ni de paiement.
        $this->assertSame(1, substr_count($sw, 'cache.put('));
        foreach (['/payer', '/q/', '/livewire', '/tableau-de-bord'] as $private) {
            $this->assertStringNotContainsString("startsWith('$private", $sw);
        }

        $offline = file_get_contents(public_path('offline.html'));
        $this->assertStringContainsString('Pas de connexion', $offline);
        $this->assertStringNotContainsString('<link rel="stylesheet"', $offline);
    }

    public function test_tables_turn_into_cards_on_phones(): void
    {
        $owner = User::factory()->create();
        $property = Property::create(['owner_id' => $owner->id, 'name' => 'Maison', 'city' => 'Cotonou', 'type' => PropertyType::Maison]);
        $property->units()->create(['label' => 'Chambre 1', 'type' => UnitType::ChambreSalon, 'default_rent' => 30000]);
        Tenant::create(['owner_id' => $owner->id, 'name' => 'Koffi', 'phone' => '+2290197000001']);

        $this->actingAs($owner)->get('/locataires')->assertSee('table-stack', false)->assertSee('data-label="Téléphone"', false)->assertSee('href="tel:+2290197000001"', false);
        $this->actingAs($owner)->get("/biens/{$property->id}")->assertSee('table-stack', false)->assertSee('data-label="Loyer"', false);
    }

    public function test_dashboard_lists_each_late_tenant_once_with_the_total(): void
    {
        $this->travelTo(now()->setDate(2027, 3, 20));
        $owner = User::factory()->create();
        $property = Property::create(['owner_id' => $owner->id, 'name' => 'Maison', 'city' => 'Cotonou', 'type' => PropertyType::Maison]);
        $unit = $property->units()->create(['label' => 'Chambre 1', 'type' => UnitType::ChambreSalon, 'default_rent' => 30000]);
        $tenant = Tenant::create(['owner_id' => $owner->id, 'name' => 'Koffi Retard', 'phone' => '+2290197000001']);
        app(LeaseManager::class)->start($unit, $tenant, [
            'rent_amount' => 30000, 'due_day' => 5, 'deposit_amount' => 0, 'advance_months' => 0, 'start_date' => '2027-01-01',
        ]);

        $html = $this->actingAs($owner)->get('/tableau-de-bord')->assertOk()
            ->assertSee('3 mois')->assertSee('90 000 F')->getContent();
        $this->assertSame(1, substr_count($html, 'Koffi Retard'));
    }
}
