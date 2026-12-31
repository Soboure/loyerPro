<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Une référence de transaction n'est unique que pour un propriétaire : deux comptes marchands
 * peuvent avoir le même numéro de transaction, et la saisie de l'un ne doit pas bloquer l'autre.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropUnique(['provider_ref']);
            $table->unique(['owner_id', 'provider_ref']);
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->unique('provider_ref');
            $table->dropUnique(['owner_id', 'provider_ref']);
        });
    }
};
