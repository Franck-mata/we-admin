<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('course_materials', function (Blueprint $table) {
            $table->foreignId('auditoire_id')->nullable()->after('code')->constrained('auditoires')->nullOnDelete();
            $table->index(['auditoire_id', 'is_active'], 'idx_course_materials_aud_active');
        });

        // Rattacher les supports existants à l'auditoire du créateur ou à AP2A par défaut
        $ap2aId = DB::table('auditoires')->where('code', 'AP2A')->value('id');
        if ($ap2aId) {
            DB::table('course_materials')->whereNull('auditoire_id')->update(['auditoire_id' => $ap2aId]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('course_materials', function (Blueprint $table) {
            $table->dropIndex('idx_course_materials_aud_active');
            $table->dropForeign(['auditoire_id']);
            $table->dropColumn('auditoire_id');
        });
    }
};
