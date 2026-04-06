<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->onDelete('set null');

            // Le type d'action (created, updated, deleted, viewed, signed, downloaded)
            $table->string('action');

            // Le modèle concerné (Document, User, Department, etc.) via polymorphisme
            $table->nullableMorphs('loggable');

            // Détails techniques
            $table->text('description')->nullable(); // Ex: "A téléchargé le rapport financier v2"
            $table->json('properties')->nullable(); // Pour stocker les anciennes vs nouvelles valeurs
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};
