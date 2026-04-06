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
        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            // --- IDENTIFICATION UNIQUE ---
            // Générée par le Model Booted : ex ARC-RH-2026-0001
            $table->string('reference')->unique();
            $table->string('title');
            $table->text('description')->nullable();

            // --- ÉTAT DU FICHIER ACTUEL (Version en cours) ---
            // On stocke ici le chemin du fichier le plus récent pour un accès rapide
            $table->string('file_path');
            $table->string('file_extension', 10)->nullable();
            $table->bigInteger('file_size')->nullable();
            $table->string('current_version')->default('1.0');

            // --- CLASSIFICATION & WORKFLOW ---
            $table->string('category')->default('Autre');
            $table->enum('status', ['draft', 'pending', 'validated', 'archived', 'rejected'])->default('draft');

            // --- PROPRIÉTÉ & HIÉRARCHIE ---
            $table->foreignId('user_id')->constrained()->onDelete('cascade'); // Auteur initial
            $table->foreignId('department_id')->constrained();
            $table->foreignId('service_id')->nullable()->constrained();

            // --- TRAÇABILITÉ ---
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('documents');
    }
};
