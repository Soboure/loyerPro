<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('unit_id')->constrained()->restrictOnDelete();
            $table->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('rent_amount'); // en FCFA
            $table->unsignedTinyInteger('due_day'); // 1 à 28
            $table->unsignedInteger('deposit_amount')->default(0); // caution
            $table->unsignedTinyInteger('advance_months')->default(0); // mois d'avance déjà versés
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->string('status', 20)->default('active'); // App\Enums\LeaseStatus : active, ended
            $table->timestamps();

            $table->index(['owner_id', 'status']);
            $table->index(['unit_id', 'status']);
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE leases ADD CONSTRAINT leases_due_day_check CHECK (due_day BETWEEN 1 AND 28)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('leases');
    }
};
