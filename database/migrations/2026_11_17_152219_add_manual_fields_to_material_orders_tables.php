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
        Schema::table('material_orders', function (Blueprint $table) {
            // Permet d'avoir une commande manuelle pour un étudiant non encore inscrit sur le site
            $table->foreignId('student_id')->nullable()->change();
            $table->string('external_student_name')->nullable()->after('student_id');
            $table->string('external_student_matricule')->nullable()->after('external_student_name');
            $table->boolean('is_manual_entry')->default(false)->after('cancellation_reason');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('material_orders', function (Blueprint $table) {
            $table->dropColumn(['external_student_name', 'external_student_matricule', 'is_manual_entry']);
            $table->foreignId('student_id')->nullable(false)->change();
        });
    }
};
