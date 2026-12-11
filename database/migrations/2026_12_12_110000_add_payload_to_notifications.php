<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            // Paramètres du modèle, pour pouvoir relancer un envoi échoué.
            $table->json('payload')->nullable()->after('kind');
            // Anti-doublon générique (rappel par échéance, quittance par reçu, résumé par mois…).
            $table->string('dedupe_key', 120)->nullable()->unique()->after('payload');
            $table->index('due_id'); // remplace l'index utilisé par la clé étrangère
        });

        Schema::table('notifications', function (Blueprint $table) {
            $table->dropUnique(['due_id', 'kind', 'channel']);
        });
    }

    public function down(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            $table->unique(['due_id', 'kind', 'channel']);
        });

        Schema::table('notifications', function (Blueprint $table) {
            $table->dropIndex(['due_id']);
            $table->dropUnique(['dedupe_key']);
            $table->dropColumn(['payload', 'dedupe_key']);
        });
    }
};
