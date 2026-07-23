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
        // A. TABLE DE PARTAGE (Pour la collaboration entre directions)
        Schema::create('document_shares', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')->constrained()->onDelete('cascade');

            // Les cibles du partage : on peut partager à une direction, un service ou un agent précis
            $table->foreignId('shared_with_department_id')->nullable()->constrained('departments')->onDelete('cascade');
            $table->foreignId('shared_with_service_id')->nullable()->constrained('services')->onDelete('cascade');
            $table->foreignId('shared_with_user_id')->nullable()->constrained('users')->onDelete('cascade');

            // Les droits d'accès : 'read' (lecture seule) ou 'edit' (co-auteur / modification)
            $table->enum('permission', ['read', 'edit'])->default('read');
            $table->foreignId('shared_by')->constrained('users'); // Qui a fait le partage
            $table->timestamps();
        });

        // B. TABLE DE WORKFLOW (Pour le circuit de validation avant signature)
        Schema::create('document_workflows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')->constrained()->onDelete('cascade');
            $table->foreignId('user_id')->constrained(); // L'utilisateur qui doit valider (ex: ton chef ou DG)
            $table->integer('step_order')->default(1); // Étape 1, Étape 2, Étape 3...
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->text('comment')->nullable(); // Utile pour écrire le motif en cas de rejet
            $table->timestamp('actioned_at')->nullable(); // Date exacte de la validation/rejet
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('document_workflows');
        Schema::dropIfExists('document_shares');
    }
};
