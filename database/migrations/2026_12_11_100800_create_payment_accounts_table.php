<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->string('provider', 20); // App\Enums\PaymentProvider : fedapay, kkiapay, momo_direct
            $table->string('momo_number', 20)->nullable(); // pour momo_direct
            $table->text('api_key')->nullable(); // chiffrée (cast « encrypted »)
            $table->text('webhook_secret')->nullable(); // chiffré, sert à vérifier la signature des webhooks
            $table->boolean('is_default')->default(false);
            $table->timestamps();

            $table->unique(['owner_id', 'provider']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_accounts');
    }
};
