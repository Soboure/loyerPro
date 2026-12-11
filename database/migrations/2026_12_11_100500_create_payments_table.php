<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('due_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('amount'); // en FCFA
            $table->string('method', 20); // App\Enums\PaymentMethod : momo_link, momo_direct, cash
            $table->string('provider', 20)->nullable(); // fedapay, kkiapay (null pour cash / MoMo direct)
            // Idempotence des webhooks : un même provider_ref ne crée jamais deux paiements.
            // NULL autorisé plusieurs fois (paiements en espèces).
            $table->string('provider_ref')->nullable()->unique();
            $table->string('status', 20)->default('pending'); // App\Enums\PaymentStatus : pending, confirmed, failed
            $table->timestamp('paid_at')->nullable();
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamps();

            $table->index(['owner_id', 'status']);
            $table->index(['owner_id', 'paid_at']); // exports et tableau de bord
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
