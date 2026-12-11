<?php

namespace Database\Seeders;

use App\Enums\DueStatus;
use App\Enums\PropertyType;
use App\Enums\UnitStatus;
use App\Enums\UnitType;
use App\Models\User;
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
            'status' => UnitStatus::Occupied,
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

        $lease = $room->leases()->create([
            'tenant_id' => $tenant->id,
            'rent_amount' => 35000,
            'due_day' => 5,
            'deposit_amount' => 70000,
            'advance_months' => 0,
            'start_date' => now()->startOfMonth(),
        ]);

        $lease->dues()->create([
            'period' => now()->format('Y-m'),
            'amount' => 35000,
            'due_date' => now()->startOfMonth()->addDays(4),
            'status' => DueStatus::Upcoming,
        ]);
    }
}
