<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('lease_id')->constrained()->restrictOnDelete();
            $table->char('period', 7); // AAAA-MM
            $table->unsignedInteger('amount'); // en FCFA
            $table->unsignedInteger('amount_paid')->default(0);
            $table->date('due_date');
            $table->string('status', 20)->default('upcoming'); // App\Enums\DueStatus : upcoming, partial, paid, overdue
            $table->timestamps();

            // Règle métier : une seule échéance par bail et par mois.
            $table->unique(['lease_id', 'period']);
            $table->index(['owner_id', 'period']);
            $table->index(['status', 'due_date']); // rappels J-3/J/J+3/J+7 et passage en retard
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE dues ADD CONSTRAINT dues_amount_paid_check CHECK (amount_paid <= amount)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('dues');
    }
};
