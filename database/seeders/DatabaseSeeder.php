<?php

namespace Database\Seeders;

use App\Enums\PropertyType;
use App\Enums\UnitType;
use App\Enums\UserRole;
use App\Models\PaymentAccount;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Rent\LeaseManager;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Données de démonstration : un propriétaire, un bien, deux unités, un bail.
     * Connexion locale : 01 90 00 00 01 / password
     */
    public function run(): void
    {
        $owner = User::factory()->create([
            'name' => 'Propriétaire Démo',
            'phone' => '+2290190000001',
            'email' => 'demo@loyerpro.test',
        ]);

        // Super-admin de démo : 01 90 00 00 00 / password (back-office /admin).
        User::factory()->create(['name' => 'Super admin', 'phone' => '+2290190000000', 'role' => UserRole::Admin]);

        // Plan Pro de démo (toutes les fonctions visibles en local).
        Subscription::create(['owner_id' => $owner->id, 'plan' => 'pro', 'billing_cycle' => 'yearly', 'units_count' => 3, 'amount' => 50000, 'status' => 'active', 'expires_at' => now()->addYear()]);

        // Comptes d'encaissement de démo (passerelle simulée en local, PAYMENTS_FAKE=true).
        PaymentAccount::create(['owner_id' => $owner->id, 'provider' => 'momo_direct', 'momo_number' => '+2290190000001']);
        PaymentAccount::create(['owner_id' => $owner->id, 'provider' => 'fedapay', 'api_key' => 'sk_sandbox_demo', 'webhook_secret' => 'wh_demo', 'sandbox' => true, 'is_default' => true]);

        $property = $owner->properties()->create([
            'name' => 'Maison Akpakpa',
            'city' => 'Cotonou',
            'district' => 'Akpakpa',
            'type' => PropertyType::Maison,
        ]);

        $room = $property->units()->create([
            'label' => 'Chambre 1',
            'type' => UnitType::ChambreSalon,
            'default_rent' => 35000,
        ]);

        $property->units()->create([
            'label' => 'Boutique A',
            'type' => UnitType::Boutique,
            'default_rent' => 50000,
        ]);

        $tenant = $owner->tenants()->create([
            'name' => 'Koffi Agbo',
            'phone' => '+2290197000001',
            'whatsapp_opt_in' => true,
            'whatsapp_opt_in_at' => now(),
        ]);

        // Bail commencé il y a deux mois avec un mois d'avance : les deux mois suivants sont en retard.
        app(LeaseManager::class)->start($room, $tenant, [
            'rent_amount' => 35000,
            'due_day' => 5,
            'deposit_amount' => 70000,
            'advance_months' => 1,
            'start_date' => now()->subMonths(2)->startOfMonth()->toDateString(),
        ]);
    }
}
