<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Journal des messages WhatsApp / SMS envoyés (pas la table des notifications Laravel).
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('due_id')->nullable()->constrained()->nullOnDelete(); // null pour le résumé mensuel
            $table->string('recipient_phone', 20);
            $table->string('channel', 20)->default('whatsapp'); // App\Enums\NotificationChannel : whatsapp, sms
            // App\Enums\NotificationKind : welcome, reminder_j_minus_3, reminder_j, reminder_j_plus_3,
            // reminder_j_plus_7, receipt, payment_owner, monthly_summary
            $table->string('kind', 30);
            $table->string('provider_message_id')->nullable()->unique(); // id renvoyé par Meta, relu par le webhook de statut
            $table->string('status', 20)->default('queued'); // App\Enums\NotificationStatus : queued, sent, delivered, read, failed
            $table->text('error')->nullable();
            $table->unsignedTinyInteger('attempts')->default(0); // relance nocturne des échecs
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            // Empêche d'envoyer deux fois le même rappel pour une échéance.
            $table->unique(['due_id', 'kind', 'channel']);
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
