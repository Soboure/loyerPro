<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->string('label', 100); // ex. « Chambre 1 », « Boutique A »
            $table->string('type', 20); // App\Enums\UnitType : entrer_coucher, chambre_salon, appartement, boutique
            $table->unsignedInteger('default_rent')->default(0); // en FCFA
            $table->string('status', 20)->default('free'); // App\Enums\UnitStatus : free, occupied
            $table->timestamps();

            $table->unique(['property_id', 'label']);
            $table->index(['owner_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('units');
    }
};
