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
        // 1. Création de la table des auditoires
        Schema::create('auditoires', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // 2. Ajout de auditoire_id sur users
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('auditoire_id')->nullable()->after('role')->constrained('auditoires')->nullOnDelete();
        });

        // 3. Ajout de auditoire_id sur students
        Schema::table('students', function (Blueprint $table) {
            $table->foreignId('auditoire_id')->nullable()->after('user_id')->constrained('auditoires')->nullOnDelete();
        });

        // 4. Ajout de auditoire_id sur courses
        Schema::table('courses', function (Blueprint $table) {
            $table->foreignId('auditoire_id')->nullable()->after('code')->constrained('auditoires')->nullOnDelete();
        });

        // 5. Ajout de auditoire_id sur class_sessions
        Schema::table('class_sessions', function (Blueprint $table) {
            $table->foreignId('auditoire_id')->nullable()->after('course_id')->constrained('auditoires')->nullOnDelete();
        });

        // 6. Peuplement des auditoires (AP2A existant + nouveaux auditoires vides)
        $now = now();
        $ap2aId = DB::table('auditoires')->insertGetId([
            'code' => 'AP2A',
            'name' => 'AP2A',
            'description' => null,
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $otherAuditoires = [
            ['code' => 'P1A', 'name' => 'P1A', 'description' => null],
            ['code' => 'P1C', 'name' => 'P1C', 'description' => null],
            ['code' => 'AP2B', 'name' => 'AP2B', 'description' => null],
            ['code' => 'P2A', 'name' => 'P2A', 'description' => null],
            ['code' => 'P2B', 'name' => 'P2B', 'description' => null],
            ['code' => 'P1D', 'name' => 'P1D', 'description' => null],
        ];

        foreach ($otherAuditoires as $aud) {
            DB::table('auditoires')->insert([
                'code' => $aud['code'],
                'name' => $aud['name'],
                'description' => $aud['description'],
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // 7. Rapprochement strict des données existantes vers AP2A (Règle RM-01 & RM-14)
        DB::table('users')->whereIn('role', ['student', 'cp', 'cpa'])->update(['auditoire_id' => $ap2aId]);
        DB::table('students')->update(['auditoire_id' => $ap2aId]);
        DB::table('courses')->update(['auditoire_id' => $ap2aId]);
        DB::table('class_sessions')->update(['auditoire_id' => $ap2aId]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('class_sessions', function (Blueprint $table) {
            $table->dropForeign(['auditoire_id']);
            $table->dropColumn('auditoire_id');
        });

        Schema::table('courses', function (Blueprint $table) {
            $table->dropForeign(['auditoire_id']);
            $table->dropColumn('auditoire_id');
        });

        Schema::table('students', function (Blueprint $table) {
            $table->dropForeign(['auditoire_id']);
            $table->dropColumn('auditoire_id');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['auditoire_id']);
            $table->dropColumn('auditoire_id');
        });

        Schema::dropIfExists('auditoires');
    }
};
