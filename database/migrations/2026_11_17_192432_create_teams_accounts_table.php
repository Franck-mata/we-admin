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
        Schema::create('teams_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('full_name'); // Nom tel qu'importé
            $table->string('normalized_name')->index(); // Nom normalisé pour la comparaison
            $table->string('teams_email')->unique();
            $table->string('initial_password');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete(); // Compte WeAdmin lié
            $table->boolean('is_acknowledged')->default(false); // L'utilisateur a masqué la carte
            $table->timestamp('acknowledged_at')->nullable();
            $table->foreignId('imported_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('teams_accounts');
    }
};
