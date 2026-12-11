<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payment_accounts', function (Blueprint $table) {
            $table->string('public_key')->nullable()->after('api_key'); // clé publique KKiaPay / FedaPay
            $table->boolean('sandbox')->default(true)->after('public_key'); // mode test du fournisseur
        });
    }

    public function down(): void
    {
        Schema::table('payment_accounts', function (Blueprint $table) {
            $table->dropColumn(['public_key', 'sandbox']);
        });
    }
};
