<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->string('plan', 20); // App\Enums\SubscriptionPlan : decouverte, essentiel, pro, premium
            $table->string('billing_cycle', 10)->default('monthly'); // monthly, yearly (2 mois offerts)
            $table->unsignedSmallInteger('units_count');
            $table->unsignedInteger('amount'); // en FCFA
            $table->string('provider_ref')->nullable()->unique(); // paiement Mobile Money de l'abonnement
            $table->string('status', 20)->default('pending'); // App\Enums\SubscriptionStatus : pending, active, expired, cancelled
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->index(['owner_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscriptions');
    }
};
